(function () {
    'use strict';

    /*
     * Configuração de precisão.
     *
     * 3 metros é uma precisão excelente, mas o navegador não consegue
     * garantir esse valor. A precisão real depende do aparelho, do GPS,
     * do céu aberto, de prédios, árvores e interferências.
     */
    var IDEAL_ACCURACY_METERS = 5;
    var GOOD_ACCURACY_METERS = 10;
    var MAX_USABLE_ACCURACY_METERS = 40;
    var GOOD_FIX_VALIDITY_MS = 15000;
    var MIN_ROUTE_STEP_METERS = 1.5;

    var mapElement = document.getElementById('map');

    if (!mapElement || !window.GpsStore) return;
    var offlineShell = document.body.classList.contains('offline-shell');
    // Continue recording even if external map assets are unavailable.
    var mapAvailable = typeof L !== 'undefined';
    if (!mapAvailable && !offlineShell) {
        mapElement.style.background = '#edf2f7';
        var mapNotice = document.createElement('div');
        mapNotice.textContent = 'Mapa indisponível. O GPS continua registrando as coordenadas.';
        mapNotice.style.cssText = 'position:absolute;top:45%;left:12%;right:12%;text-align:center;color:#475569';
        mapElement.appendChild(mapNotice);
    }
    function plainMarker(point) {
        return { addTo:function(){return this;}, setLatLng:function(p){point=p;}, getLatLng:function(){return point;}, getElement:function(){return null;} };
    }
    var noMap = {setView:function(){return this;}};
    var mapLib = mapAvailable ? L : {map:function(){return noMap;},tileLayer:function(){return {addTo:function(){}};},divIcon:function(){return null;},polyline:function(){return {addTo:function(){return this;},setLatLngs:function(){}};},marker:plainMarker,circle:function(){return {addTo:function(){return this;},setLatLng:function(){},setRadius:function(){}};}};

    var startBtn = document.getElementById('start-btn');
    var stopBtn = document.getElementById('stop-btn');
    var enableGpsBtn = document.getElementById('btn-enable-gps');
    var permissionOverlay = document.getElementById('gps-permission-overlay');
    var distanceEl = document.getElementById('distance');
    var timeEl = document.getElementById('time');
    var accuracyEl = document.getElementById('gps-accuracy');
    var statusEl = document.getElementById('gps-status');
    var logEl = document.getElementById('log-message');

    var map = mapLib.map('map', {
        zoomControl: true
    }).setView([-4.089, -63.141], 16);

    mapLib.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            maxZoom: 20,
            attribution: '&copy; OpenStreetMap'
        }
    ).addTo(map);

    var carIcon = mapLib.divIcon({
        className: 'gps-car-marker',
        html: ''
            + '<div class="gps-car-marker__wrapper" data-car-wrapper>'
            + '  <span class="gps-car-marker__pulse"></span>'
            + '  <span class="gps-car-marker__direction"></span>'
            + '  <span class="gps-car-marker__body">'
            + '    <i class="fa-solid fa-car-side" aria-hidden="true"></i>'
            + '  </span>'
            + '</div>',
        iconSize: [30, 30],
        iconAnchor: [15, 15]
    });

    var currentMarker = null;
    var accuracyCircle = null;
    var routeLine = mapLib.polyline([], {
        weight: 6,
        opacity: 0.9
    }).addTo(map);

    var watchId = null;
    var tracking = false;
    var saving = false;
    var path = [];
    var distanceMeters = 0;
    var startedAt = 0;
    var elapsedBeforePause = 0;
    var timerId = null;
    var lastPosition = null;
    var lastVisualPosition = null;
    var initialCentered = false;
    var lastHeading = 0;
    var lastAcceptedAt = 0;
    var bestAccuracy = Infinity;
    var smoothedPosition = null;
    var currentAccuracy = Infinity;
    var localRoute = null, restoredRoute = null, ready = false, pending = false, lockRelease = null, wakeLock = null;
    var writeChain = Promise.resolve(), lastFixAt = 0, lastCheckpointAt = 0;
    window.GPS_ROUTE_BUSY = true;
    function emitChange(){ document.dispatchEvent(new CustomEvent('gps:local-change')); }
    function setBusy(value){ window.GPS_ROUTE_BUSY = value; var change = document.getElementById('change-request-btn'); if(change) change.disabled=value; }
    async function holdLock(){
        if (!navigator.locks) return true;
        return new Promise(function(resolve){
            navigator.locks.request('anexo-gps-tracking', {ifAvailable:true}, function(lock){
                if(!lock){resolve(false);return;}
                return new Promise(function(release){lockRelease=release;resolve(true);});
            }).catch(function(){resolve(false);});
        });
    }
    function releaseLock(){if(lockRelease){lockRelease();lockRelease=null;}}
    async function keepAwake(){
        if(!tracking || document.hidden || !navigator.wakeLock || wakeLock) return;
        try {var lock=await navigator.wakeLock.request('screen'); if(!tracking){await lock.release();return;} wakeLock=lock;var el=document.getElementById('pwa-wake');if(el)el.hidden=false;lock.addEventListener('release',function(){wakeLock=null;if(el)el.hidden=true;});} catch(e) { /* device may refuse */ }
    }
    function releaseWake(){if(wakeLock)wakeLock.release().catch(function(){});}
    function snapshot(status){return Object.assign({},localRoute,{status:status||'active',path:path.slice(),distance:Number(distanceMeters.toFixed(3)),duration:Math.max(0,Math.round(currentDuration())),updatedAt:Date.now(),lastFixAt:lastFixAt});}
    function persist(){
        if(!localRoute || !tracking) return;
        var record=snapshot('active');
        lastCheckpointAt=Date.now();
        writeChain=writeChain.catch(function(){}).then(function(){return GpsStore.save(record);}).catch(function(e){setLog('Falha ao guardar a rota no aparelho. Não feche o aplicativo; tente finalizar novamente.',true);});
    }
    function applyRoute(record){
        localRoute=record; restoredRoute=null; tracking=true; saving=false; pending=false;
        path=record.path.slice();distanceMeters=record.distance;elapsedBeforePause=record.duration;startedAt=Date.now();lastFixAt=record.lastFixAt||0;
        // After a suspension, the first point is an anchor; don't invent an unobserved segment.
        lastPosition=null;smoothedPosition=null;routeLine.setLatLngs(path);if(path.length)map.setView(path[path.length-1],17);
        setBusy(true);if(startBtn)startBtn.disabled=true;if(stopBtn)stopBtn.disabled=false;
        window.clearInterval(timerId);timerId=window.setInterval(tick,1000);refreshStats();keepAwake();emitChange();
        setLog('Rota retomada. Mantenha o aplicativo aberto e a tela ligada.');
    }
    async function initialize(){
        try {
            if(!await holdLock()){setLog('O GPS já está aberto em outra janela. Feche-a e recarregue.',true);return;}
            var record=await GpsStore.get();ready=true;
            if(record && !offlineShell && record.owner!==window.GPS_PWA_OWNER){ready=false;setLog('Existe uma rota de outra conta neste aparelho. Entre com a conta original.',true);releaseLock();return;}
            if(record && record.status==='pending'){localRoute=record;pending=true;setBusy(true);setLog('Rota finalizada e armazenada. Aguardando sincronização.');if(window.GpsPwa)window.GpsPwa.sync();
                if(!await GpsStore.get())document.dispatchEvent(new CustomEvent('gps:sync-complete',{detail:{}}));return;}
            if(record && record.status==='active'){
                if(offlineShell){restoredRoute=record;setBusy(true);startBtn.disabled=false;setLog('Toque em Retomar rota local para continuar o registro.');return;}
                window.ROTA_SOLICITACAO_ID=record.requestId;
                if(!window.ROTA_SOLICITACAO || Number(window.ROTA_SOLICITACAO.solicitacao_id)!==record.requestId){
                    window.ROTA_SOLICITACAO=null;
                    var dest=document.getElementById('route-destination');if(dest)dest.classList.remove('is-visible');
                }
                applyRoute(record);enableGps();return;
            }
            setBusy(false);
            if(offlineShell){setLog('Nenhuma rota em andamento neste aparelho. Conecte-se para iniciar.');return;}
            if(navigator.geolocation)enableGps();else if(permissionOverlay)permissionOverlay.style.display='block';
        } catch(e){ready=false;setLog('Não foi possível acessar o armazenamento local. Não inicie uma rota. '+e.message,true);releaseLock();}
    }

    function setLog(message, isError) {
        if (!logEl) {
            return;
        }

        logEl.textContent = message;
        logEl.style.color = isError ? '#dc2626' : '';
    }

    function setStartButtonMode(mode) {
        if (!startBtn) {
            return;
        }

        if (offlineShell) { startBtn.textContent='Retomar rota local'; return; }
        if (mode === 'new') {
            startBtn.innerHTML = '<i class="fa-solid fa-plus"></i> Nova rota';
            return;
        }

        startBtn.innerHTML = '<i class="fa-solid fa-play"></i> Iniciar';
    }

    function pad2(value) {
        return String(value).padStart(2, '0');
    }

    function formatTime(milliseconds) {
        var total = Math.max(0, Math.floor(milliseconds / 1000));
        var hours = Math.floor(total / 3600);
        var minutes = Math.floor((total % 3600) / 60);
        var seconds = total % 60;

        return pad2(hours) + ':' + pad2(minutes) + ':' + pad2(seconds);
    }

    function currentDuration() {
        if (tracking) {
            return elapsedBeforePause + Math.max(0, Date.now() - startedAt);
        }

        return elapsedBeforePause;
    }

    function refreshStats() {
        if (distanceEl) {
            distanceEl.textContent = (distanceMeters / 1000).toFixed(2) + ' km';
        }

        if (timeEl) {
            timeEl.textContent = formatTime(currentDuration());
        }
    }

    function tick(){refreshStats();if(tracking && Date.now()-lastCheckpointAt>=10000)persist();}

    function metersBetween(first, second) {
        var earthRadius = 6371000;
        var lat1 = first.lat * Math.PI / 180;
        var lat2 = second.lat * Math.PI / 180;
        var deltaLat = (second.lat - first.lat) * Math.PI / 180;
        var deltaLng = (second.lng - first.lng) * Math.PI / 180;

        var value = Math.sin(deltaLat / 2) * Math.sin(deltaLat / 2)
            + Math.cos(lat1)
            * Math.cos(lat2)
            * Math.sin(deltaLng / 2)
            * Math.sin(deltaLng / 2);

        return earthRadius
            * 2
            * Math.atan2(Math.sqrt(value), Math.sqrt(1 - value));
    }

    function normalizeHeading(value) {
        var heading = Number(value);

        if (!isFinite(heading)) {
            return null;
        }

        heading %= 360;

        if (heading < 0) {
            heading += 360;
        }

        return heading;
    }

    function calculateHeading(from, to) {
        if (!from || !to) {
            return null;
        }

        var lat1 = from.lat * Math.PI / 180;
        var lat2 = to.lat * Math.PI / 180;
        var deltaLng = (to.lng - from.lng) * Math.PI / 180;

        var y = Math.sin(deltaLng) * Math.cos(lat2);
        var x = Math.cos(lat1) * Math.sin(lat2)
            - Math.sin(lat1) * Math.cos(lat2) * Math.cos(deltaLng);

        var heading = Math.atan2(y, x) * 180 / Math.PI;

        return normalizeHeading(heading);
    }

    function updateCarRotation(heading) {
        var normalized = normalizeHeading(heading);

        if (normalized === null || !currentMarker) {
            return;
        }

        lastHeading = normalized;

        var markerElement = currentMarker.getElement();

        if (!markerElement) {
            return;
        }

        var wrapper = markerElement.querySelector('[data-car-wrapper]');

        if (!wrapper) {
            return;
        }

        wrapper.style.transform = 'rotate(' + normalized + 'deg)';
    }

    function accuracyQuality(accuracy) {
        if (accuracy <= IDEAL_ACCURACY_METERS) {
            return {
                label: 'Excelente',
                color: '#15803d'
            };
        }

        if (accuracy <= GOOD_ACCURACY_METERS) {
            return {
                label: 'Boa',
                color: '#15803d'
            };
        }

        if (accuracy <= 20) {
            return {
                label: 'Regular',
                color: '#d97706'
            };
        }

        return {
            label: 'Baixa',
            color: '#dc2626'
        };
    }

    function updateAccuracyDisplay(accuracy) {
        if (!accuracyEl) {
            return;
        }

        var rounded = Math.max(0, Math.round(accuracy));
        var quality = accuracyQuality(rounded);

        accuracyEl.textContent = 'Precisão: ' + rounded + 'm • ' + quality.label;
        accuracyEl.style.color = quality.color;
    }

    function smoothingFactor(accuracy) {
        if (accuracy <= IDEAL_ACCURACY_METERS) {
            return 0.92;
        }

        if (accuracy <= GOOD_ACCURACY_METERS) {
            return 0.78;
        }

        if (accuracy <= 20) {
            return 0.58;
        }

        return 0.38;
    }

    function smoothPoint(point, accuracy) {
        if (!smoothedPosition) {
            smoothedPosition = {
                lat: point.lat,
                lng: point.lng
            };

            return {
                lat: point.lat,
                lng: point.lng
            };
        }

        var factor = smoothingFactor(accuracy);

        smoothedPosition = {
            lat: smoothedPosition.lat
                + (point.lat - smoothedPosition.lat) * factor,
            lng: smoothedPosition.lng
                + (point.lng - smoothedPosition.lng) * factor
        };

        return {
            lat: smoothedPosition.lat,
            lng: smoothedPosition.lng
        };
    }

    function shouldAcceptFix(accuracy) {
        if (!isFinite(accuracy) || accuracy <= 0) {
            return false;
        }

        /*
         * Uma leitura ruim não substitui imediatamente uma leitura boa recente.
         * Isso evita o carro "pular" de rua por causa de oscilações do GPS.
         */
        if (
            accuracy > MAX_USABLE_ACCURACY_METERS
            && currentMarker
            && Date.now() - lastAcceptedAt < GOOD_FIX_VALIDITY_MS
        ) {
            return false;
        }

        return true;
    }

    function updateAccuracyCircle(point, accuracy) {
        if (!accuracyCircle) {
            accuracyCircle = mapLib.circle(point, {
                radius: accuracy,
                interactive: false,
                weight: 1,
                opacity: 0.45,
                fillOpacity: 0.08
            }).addTo(map);

            return;
        }

        accuracyCircle.setLatLng(point);
        accuracyCircle.setRadius(accuracy);
    }

    function onPosition(position) {
        var coords = position.coords;
        var rawPoint = {
            lat: Number(coords.latitude),
            lng: Number(coords.longitude)
        };

        if (!isFinite(rawPoint.lat) || !isFinite(rawPoint.lng)) {
            return;
        }

        var accuracy = Number(coords.accuracy);

        if (!isFinite(accuracy) || accuracy <= 0) {
            accuracy = 999;
        }

        currentAccuracy = accuracy;
        bestAccuracy = Math.min(bestAccuracy, accuracy);
        updateAccuracyDisplay(accuracy);

        if (statusEl) {
            statusEl.classList.toggle(
                'active',
                accuracy <= MAX_USABLE_ACCURACY_METERS
            );
        }

        if (!shouldAcceptFix(accuracy)) {
            setLog(
                'Aguardando uma leitura GPS melhor. Precisão atual: '
                + Math.round(accuracy)
                + 'm.',
                false
            );
            return;
        }

        var point = smoothPoint(rawPoint, accuracy);
        var deviceHeading = normalizeHeading(coords.heading);
        var calculatedHeading = lastVisualPosition
            ? calculateHeading(lastVisualPosition, point)
            : null;
        var effectiveHeading = deviceHeading !== null
            ? deviceHeading
            : calculatedHeading;

        if (!currentMarker) {
            currentMarker = mapLib.marker(point, {
                icon: carIcon,
                interactive: false,
                keyboard: false,
                zIndexOffset: 1000
            }).addTo(map);

            updateCarRotation(
                effectiveHeading !== null
                    ? effectiveHeading
                    : lastHeading
            );
        } else {
            currentMarker.setLatLng(point);

            if (effectiveHeading !== null) {
                updateCarRotation(effectiveHeading);
            }
        }

        updateAccuracyCircle(point, accuracy);

        lastVisualPosition = {
            lat: point.lat,
            lng: point.lng
        };

        lastAcceptedAt = Date.now();

        if (!initialCentered) {
            map.setView(
                point,
                accuracy <= GOOD_ACCURACY_METERS ? 18 : 17
            );
            initialCentered = true;
        }

        if (startBtn && ready && !offlineShell && !tracking && !saving && !pending && !window.GPS_ROUTE_BUSY) {
            startBtn.disabled = false;

            if (!window.ROTA_SOLICITACAO_ID) {
                setStartButtonMode('new');
            }
        }

        if (!tracking) {
            if (pending || saving || !ready) return;
            if (accuracy <= GOOD_ACCURACY_METERS) {
                setLog(
                    'GPS pronto. Precisão atual: '
                    + Math.round(accuracy)
                    + 'm.'
                );
            }

            return;
        }

        // Never infer distance across a long gap or poor GPS fix.
        if(accuracy > MAX_USABLE_ACCURACY_METERS) return;
        if(path.length>=100000){setLog('Limite de pontos atingido. Finalize esta rota.',true);return;}
        if(lastFixAt && Date.now()-lastFixAt>60000){lastPosition=null;smoothedPosition=null;}
        lastFixAt=Date.now();
        if (lastPosition) {
            var step = metersBetween(lastPosition, point);

            /*
             * O passo mínimo cresce um pouco quando a precisão está pior.
             * Isso reduz distância falsa causada pelo GPS parado.
             */
            var dynamicMinimumStep = Math.max(
                MIN_ROUTE_STEP_METERS,
                Math.min(accuracy * 0.20, 8)
            );

            /*
             * Também rejeita saltos incompatíveis com uma rota normal.
             */
            var maximumReasonableStep = Math.max(
                120,
                accuracy * 6
            );

            if (
                step >= dynamicMinimumStep
                && step <= maximumReasonableStep
            ) {
                distanceMeters += step;
                lastPosition = point;
                path.push({
                    lat: point.lat,
                    lng: point.lng
                });
                routeLine.setLatLngs(path);
            }
        } else {
            lastPosition = point;
            path.push({
                lat: point.lat,
                lng: point.lng
            });
            routeLine.setLatLngs(path);
        }

        refreshStats();
        persist();
    }

    function onGpsError(error) {
        var message = error && error.message
            ? error.message
            : 'permissão negada ou GPS indisponível.';

        setLog('Não foi possível obter o GPS: ' + message, true);

        if (permissionOverlay) {
            permissionOverlay.style.display = 'block';
        }
    }

    function enableGps() {
        if (!navigator.geolocation) {
            setLog('Este aparelho não oferece geolocalização.', true);
            return;
        }

        if (watchId !== null) {
            navigator.geolocation.clearWatch(watchId);
        }

        watchId = navigator.geolocation.watchPosition(
            onPosition,
            onGpsError,
            {
                enableHighAccuracy: true,
                maximumAge: 0,
                timeout: 30000
            }
        );

        if (permissionOverlay) {
            permissionOverlay.style.display = 'none';
        }

        setLog(
            'Buscando sinal GPS de alta precisão. '
            + 'Em área aberta, aguarde alguns segundos.'
        );
    }

    async function startTracking() {
        if(!ready || tracking || saving || pending) return;
        if(offlineShell){if(restoredRoute){applyRoute(restoredRoute);enableGps();}return;}
        if (!window.ROTA_SOLICITACAO_ID) {
            return;
        }

        if (!currentMarker || currentAccuracy > MAX_USABLE_ACCURACY_METERS || Date.now()-lastAcceptedAt>GOOD_FIX_VALIDITY_MS) {
            setLog('Aguarde uma posição GPS recente com boa precisão.', true);
            return;
        }

        saving=true;setBusy(true);if(startBtn)startBtn.disabled=true;
        try{
            var uuid=crypto.randomUUID ? crypto.randomUUID() : Array.from(crypto.getRandomValues(new Uint8Array(16)),b=>b.toString(16).padStart(2,'0')).join('');
            var currentPoint=currentMarker.getLatLng();
            localRoute=await GpsStore.create({id:uuid,owner:window.GPS_PWA_OWNER,requestId:Number(window.ROTA_SOLICITACAO_ID),status:'active',path:[{lat:currentPoint.lat,lng:currentPoint.lng}],distance:0,duration:0,updatedAt:Date.now(),lastFixAt:Date.now()});
            if(navigator.storage && navigator.storage.persist)navigator.storage.persist().catch(function(){});
        }catch(e){saving=false;setBusy(false);if(startBtn)startBtn.disabled=false;setLog('Não foi possível iniciar a rota local: '+e.message,true);return;}
        tracking = true;
        saving = false;
        path = [];
        distanceMeters = 0;
        elapsedBeforePause = 0;
        lastPosition = null;
        /*
         * Mantém a posição visual filtrada, mas reinicia os pontos da rota.
         */
        routeLine.setLatLngs([]);

        var current = currentMarker.getLatLng();
        lastPosition = {
            lat: current.lat,
            lng: current.lng
        };

        path.push(lastPosition);
        routeLine.setLatLngs(path);
        startedAt = Date.now();lastFixAt=startedAt;keepAwake();emitChange();

        setStartButtonMode('start');

        if (startBtn) {
            startBtn.disabled = true;
        }

        if (stopBtn) {
            stopBtn.disabled = false;
        }

        window.clearInterval(timerId);
        timerId = window.setInterval(tick, 1000);

        refreshStats();
        setLog(
            'Rota em andamento. Precisão atual: '
            + (isFinite(currentAccuracy)
                ? Math.round(currentAccuracy) + 'm.'
                : 'calculando...')
        );
    }

    function resetAfterSave() {
        path = [];
        distanceMeters = 0;
        elapsedBeforePause = 0;
        lastPosition = null;
        routeLine.setLatLngs([]);
        refreshStats();

        sessionStorage.removeItem('gps_rota_solicitacao');

        window.ROTA_SOLICITACAO = null;
        window.ROTA_SOLICITACAO_ID = null;
        window.ROTA_SOLICITANTE_ID = null;
        window.ROTA_SOLICITANTE_CPF = null;
        window.ROTA_AJUDA_TIPO_ID = null;
        window.ROTA_AJUDA_TIPO_NOME = null;

        var destination = document.getElementById('route-destination');

        if (destination) {
            destination.classList.remove('is-visible');
        }

        if (stopBtn) {
            stopBtn.disabled = true;
        }

        if (startBtn) {
            /*
             * Nova rota deve sempre ficar disponível após o salvamento.
             * Se o GPS ainda não estiver pronto, a seleção abre normalmente
             * e o rastreamento aguarda a próxima posição válida.
             */
            startBtn.disabled = false;
            setStartButtonMode('new');
        }

        document.dispatchEvent(
            new CustomEvent('rota:nova-rota')
        );
    }

    async function stopTracking() {
        if (!tracking || saving) return;
        saving=true; tracking=false;elapsedBeforePause+=Math.max(0,Date.now()-startedAt);
        window.clearInterval(timerId);timerId=null;
        if(stopBtn)stopBtn.disabled=true;if(startBtn)startBtn.disabled=true;
        try {
            await writeChain;
            var record=snapshot('pending');record.finishedAt=Date.now();
            await GpsStore.save(record);localRoute=record;pending=true;saving=false;releaseWake();if(watchId!==null){navigator.geolocation.clearWatch(watchId);watchId=null;}
            refreshStats();emitChange();setLog('Rota finalizada e guardada neste aparelho. Envio automático ao servidor quando houver conexão.');
            if(window.GpsPwa)window.GpsPwa.sync();
        }catch(e){saving=false;tracking=true;startedAt=Date.now();timerId=window.setInterval(tick,1000);if(stopBtn)stopBtn.disabled=false;setLog('Não foi possível guardar a rota. Tente finalizar novamente: '+e.message,true);}
    }
    document.addEventListener('gps:sync-complete',function(e){
        if(!pending || !localRoute && !ready)return;
        GpsStore.get().then(function(record){if(record)return;pending=false;localRoute=null;setBusy(false);resetAfterSave();if(offlineShell && startBtn)startBtn.disabled=true;else if(!offlineShell)enableGps();setLog(e.detail.id?'Rota #'+e.detail.id+' sincronizada.':'Rota sincronizada.');});
    });
    document.addEventListener('visibilitychange',function(){
        if(tracking){persist();if(document.hidden){setLog('O navegador pode suspender o GPS em segundo plano.');}else{keepAwake();enableGps();}}
    });
    window.addEventListener('pagehide',function(){if(tracking)persist();releaseWake();releaseLock();});
    window.addEventListener('pageshow',function(e){if(e.persisted)window.location.reload();});

    if (enableGpsBtn) {
        enableGpsBtn.addEventListener('click', enableGps);
    }

    if (startBtn) {
        startBtn.addEventListener('click', startTracking);
    }

    if (stopBtn) {
        stopBtn.addEventListener('click', stopTracking);
    }

    document.addEventListener(
        'rota:solicitacao-selecionada',
        function () {
            setStartButtonMode('start');

            if (startBtn && currentMarker && ready && !window.GPS_ROUTE_BUSY) {
                startBtn.disabled = false;
            }

            setLog('Destino selecionado. A rota será iniciada.');
        }
    );

    window.addEventListener('beforeunload', function (event) {
        if (!tracking && !saving) {
            return;
        }

        event.preventDefault();
        event.returnValue = '';
    });

    setStartButtonMode(window.ROTA_SOLICITACAO_ID ? 'start' : 'new');

    initialize();
    window.gpsRouteMap = mapAvailable ? map : null;
})();
