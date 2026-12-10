(function () {
    'use strict';

    var SAVE_URL = '/anexo/gpsemas/save_route.php';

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

    if (!mapElement || typeof L === 'undefined') {
        return;
    }

    var startBtn = document.getElementById('start-btn');
    var stopBtn = document.getElementById('stop-btn');
    var enableGpsBtn = document.getElementById('btn-enable-gps');
    var permissionOverlay = document.getElementById('gps-permission-overlay');
    var distanceEl = document.getElementById('distance');
    var timeEl = document.getElementById('time');
    var accuracyEl = document.getElementById('gps-accuracy');
    var statusEl = document.getElementById('gps-status');
    var logEl = document.getElementById('log-message');

    var map = L.map('map', {
        zoomControl: true
    }).setView([-4.089, -63.141], 16);

    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            maxZoom: 20,
            attribution: '&copy; OpenStreetMap'
        }
    ).addTo(map);

    var carIcon = L.divIcon({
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
    var routeLine = L.polyline([], {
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
            accuracyCircle = L.circle(point, {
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
            currentMarker = L.marker(point, {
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

        if (startBtn && !tracking && !saving) {
            startBtn.disabled = false;

            if (!window.ROTA_SOLICITACAO_ID) {
                setStartButtonMode('new');
            }
        }

        if (!tracking) {
            if (accuracy <= GOOD_ACCURACY_METERS) {
                setLog(
                    'GPS pronto. Precisão atual: '
                    + Math.round(accuracy)
                    + 'm.'
                );
            }

            return;
        }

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

    function startTracking() {
        if (!window.ROTA_SOLICITACAO_ID) {
            return;
        }

        if (!currentMarker) {
            setLog('Aguarde o GPS localizar o aparelho.', true);
            return;
        }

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
        startedAt = Date.now();

        setStartButtonMode('start');

        if (startBtn) {
            startBtn.disabled = true;
        }

        if (stopBtn) {
            stopBtn.disabled = false;
        }

        window.clearInterval(timerId);
        timerId = window.setInterval(refreshStats, 1000);

        refreshStats();
        setLog(
            'Rota em andamento. Precisão atual: '
            + (isFinite(currentAccuracy)
                ? Math.round(currentAccuracy) + 'm.'
                : 'calculando...')
        );
    }

    function fetchJsonWithTimeout(url, options, timeoutMs) {
        var controller = new AbortController();
        var timeout = window.setTimeout(function () {
            controller.abort();
        }, timeoutMs);

        options.signal = controller.signal;

        return fetch(url, options).then(async function (response) {
            window.clearTimeout(timeout);

            var text = await response.text();
            var payload = null;

            try {
                payload = JSON.parse(text);
            } catch (error) {
                throw new Error(
                    'O servidor respondeu sem JSON. Verifique o endpoint save_route.php.'
                );
            }

            if (!response.ok || !payload || payload.status !== 'success') {
                var details = '';

                if (payload && payload.sqlstate) {
                    details += ' SQLSTATE: ' + payload.sqlstate + '.';
                }

                if (payload && payload.driver_code) {
                    details += ' Código: ' + payload.driver_code + '.';
                }

                throw new Error(
                    (payload && payload.message
                        ? payload.message
                        : 'Não foi possível salvar a rota.')
                    + details
                );
            }

            return payload;
        }).catch(function (error) {
            window.clearTimeout(timeout);

            if (error && error.name === 'AbortError') {
                throw new Error(
                    'O servidor demorou mais de 30 segundos para responder.'
                );
            }

            throw error;
        });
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
        if (!tracking || saving) {
            return;
        }

        saving = true;
        tracking = false;
        elapsedBeforePause += Math.max(0, Date.now() - startedAt);

        window.clearInterval(timerId);
        timerId = null;

        if (currentMarker && path.length === 0) {
            var current = currentMarker.getLatLng();

            path.push({
                lat: current.lat,
                lng: current.lng
            });
        }

        if (stopBtn) {
            stopBtn.disabled = true;
        }

        if (startBtn) {
            startBtn.disabled = true;
        }

        refreshStats();
        setLog('Salvando rota no banco...');

        var payload = {
            csrf_token: window.GPS_ROTA_CSRF || '',
            solicitacao_id: Number(window.ROTA_SOLICITACAO_ID || 0),
            distance: Number(distanceMeters.toFixed(3)),
            duration: Math.max(0, Math.round(elapsedBeforePause)),
            path: path
        };

        try {
            var result = await fetchJsonWithTimeout(
                SAVE_URL,
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    redirect: 'error',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': window.GPS_ROTA_CSRF || ''
                    },
                    body: JSON.stringify(payload)
                },
                30000
            );

            saving = false;

            window.alert(
                'Rota salva com sucesso!\nCódigo da rota: #' + result.id
            );

            resetAfterSave();
            setLog('Rota #' + result.id + ' salva. Clique em Nova rota para continuar.');
        } catch (error) {
            saving = false;
            tracking = true;
            startedAt = Date.now();

            timerId = window.setInterval(refreshStats, 1000);

            if (stopBtn) {
                stopBtn.disabled = false;
            }

            setLog(
                error && error.message
                    ? error.message
                    : 'Erro ao salvar a rota.',
                true
            );

            window.alert(
                error && error.message
                    ? error.message
                    : 'Erro ao salvar a rota.'
            );
        }
    }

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

            if (startBtn && currentMarker) {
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

    if (navigator.geolocation) {
        enableGps();
    } else if (permissionOverlay) {
        permissionOverlay.style.display = 'block';
    }

    window.gpsRouteMap = map;
})();
