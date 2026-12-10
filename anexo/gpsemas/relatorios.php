<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../dist/auth/authGuard.php';
auth_guard();
header('Cache-Control: no-store, private');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = (string) $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <base href="/anexo/gpsemas/">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0, viewport-fit=cover"
    >
    <title>Rotas salvas - ANEXO</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    >
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    >

    <style>
        :root {
            --primary: #3a57e8;
            --primary-dark: #2942c7;
            --danger: #dc3545;
            --danger-soft: #fff1f2;
            --success: #198754;
            --text: #1f2937;
            --muted: #6b7280;
            --border: #e5e7eb;
            --surface: #ffffff;
            --background: #f4f6fb;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html {
            -webkit-text-size-adjust: 100%;
        }

        body {
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: Inter, Arial, sans-serif;
        }

        body.route-modal-open {
            overflow: hidden;
        }

        button,
        input {
            font: inherit;
        }

        .page-shell {
            width: min(1440px, 100%);
            margin: 0 auto;
            padding: 22px;
        }

        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 16px;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 18px 20px;
            background: var(--surface);
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.05);
        }

        .page-title-wrap {
            min-width: 0;
        }

        .page-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
            font-size: 1.35rem;
            line-height: 1.25;
        }

        .page-title i {
            color: var(--primary);
        }

        .page-subtitle {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: 0.82rem;
            line-height: 1.45;
        }

        .back-button,
        .action-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 40px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            cursor: pointer;
        }

        .back-button {
            flex: 0 0 auto;
            border: 1px solid var(--border);
            padding: 0 14px;
            background: #fff;
            color: #4b5563;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }

        .summary-card {
            min-width: 0;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 15px;
            background: var(--surface);
        }

        .summary-card span,
        .summary-card strong {
            display: block;
        }

        .summary-card span {
            margin-bottom: 5px;
            color: var(--muted);
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        .summary-card strong {
            overflow-wrap: anywhere;
            font-size: 1.08rem;
        }

        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }

        .search-field {
            position: relative;
            width: min(540px, 100%);
        }

        .search-field i {
            position: absolute;
            top: 50%;
            left: 13px;
            color: #94a3b8;
            transform: translateY(-50%);
            pointer-events: none;
        }

        .search-field input {
            width: 100%;
            min-height: 44px;
            border: 1px solid #cfd6e3;
            border-radius: 11px;
            padding: 0 14px 0 39px;
            outline: none;
            background: #fff;
            color: var(--text);
        }

        .search-field input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(58, 87, 232, 0.11);
        }

        .result-counter {
            color: var(--muted);
            font-size: 0.78rem;
            font-weight: 600;
        }

        .table-container {
            width: 100%;
            overflow: hidden;
            border: 1px solid var(--border);
            border-radius: 16px;
            background: var(--surface);
        }

        .table-scroll {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1260px;
            border-collapse: collapse;
        }

        thead {
            background: #f8fafc;
        }

        th,
        td {
            border-bottom: 1px solid var(--border);
            padding: 13px 14px;
            text-align: left;
            vertical-align: middle;
        }

        th {
            color: var(--muted);
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.045em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        td {
            color: #374151;
            font-size: 0.79rem;
            line-height: 1.45;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        tbody tr:hover {
            background: #fbfcff;
        }

        .cell-main {
            display: block;
            color: var(--text);
            font-weight: 700;
        }

        .cell-sub {
            display: block;
            margin-top: 3px;
            color: var(--muted);
            font-size: 0.69rem;
        }

        .help-badge,
        .status-badge {
            display: inline-flex;
            align-items: center;
            max-width: 230px;
            border-radius: 999px;
            padding: 5px 9px;
            font-size: 0.68rem;
            font-weight: 700;
            line-height: 1.25;
        }

        .help-badge {
            background: #eef2ff;
            color: #334fc1;
        }

        .status-badge {
            background: #eef1f5;
            color: #526071;
        }

        .status-badge.is-done {
            background: #e8f7ee;
            color: #137a40;
        }

        .status-badge.is-pending {
            background: #fff5d6;
            color: #8a6100;
        }

        .route-actions {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .action-button {
            min-height: 36px;
            border: 1px solid transparent;
            padding: 0 11px;
            font-size: 0.74rem;
        }

        .action-button.view {
            background: var(--primary);
            color: #fff;
        }

        .action-button.view:hover {
            background: var(--primary-dark);
        }

        .action-button.delete {
            border-color: #fecdd3;
            background: #fff;
            color: var(--danger);
        }

        .empty-state {
            padding: 40px 18px !important;
            color: var(--muted);
            text-align: center;
        }

        .loading-row {
            opacity: 0.55;
            pointer-events: none;
        }

        /* Modal somente de visualização */
        .route-viewer {
            position: fixed;
            inset: 0;
            z-index: 6000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
            background: rgba(15, 23, 42, 0.72);
            backdrop-filter: blur(5px);
        }

        .route-viewer.is-open {
            display: flex;
        }

        .route-viewer__dialog {
            display: flex;
            width: min(1220px, 100%);
            height: min(830px, calc(100dvh - 36px));
            min-height: 0;
            flex-direction: column;
            overflow: hidden;
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 28px 80px rgba(15, 23, 42, 0.35);
        }

        .route-viewer__header {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 15px 17px;
            border-bottom: 1px solid var(--border);
        }

        .route-viewer__title {
            margin: 0;
            font-size: 1.02rem;
        }

        .route-viewer__subtitle {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 0.72rem;
        }

        .route-viewer__close {
            display: inline-flex;
            flex: 0 0 40px;
            width: 40px;
            height: 40px;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--border);
            border-radius: 11px;
            background: #fff;
            color: #4b5563;
            cursor: pointer;
        }

        .route-viewer__body {
            display: grid;
            flex: 1 1 auto;
            grid-template-columns: minmax(300px, 360px) minmax(0, 1fr);
            min-height: 0;
            overflow: hidden;
            background: #f6f8fc;
        }

        .route-viewer__details {
            min-height: 0;
            overflow-y: auto;
            border-right: 1px solid var(--border);
            padding: 14px;
            background: #fff;
        }

        .route-viewer__map-wrap {
            position: relative;
            min-width: 0;
            min-height: 0;
        }

        #route-viewer-map {
            width: 100%;
            height: 100%;
            min-height: 360px;
            background: #eef1f5;
        }

        .viewer-loading {
            display: flex;
            min-height: 260px;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: var(--muted);
            text-align: center;
        }

        .viewer-card {
            margin-bottom: 11px;
            overflow: hidden;
            border: 1px solid var(--border);
            border-radius: 14px;
            background: #fff;
        }

        .viewer-card__title {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            padding: 11px 12px;
            border-bottom: 1px solid #eef1f5;
            font-size: 0.74rem;
        }

        .viewer-card__title i {
            color: var(--primary);
        }

        .viewer-row {
            display: grid;
            grid-template-columns: 95px minmax(0, 1fr);
            gap: 8px;
            padding: 9px 12px;
            border-bottom: 1px solid #eef1f5;
        }

        .viewer-row:last-child {
            border-bottom: 0;
        }

        .viewer-row span {
            color: var(--muted);
            font-size: 0.61rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .viewer-row strong {
            min-width: 0;
            overflow-wrap: anywhere;
            color: var(--text);
            font-size: 0.72rem;
            line-height: 1.45;
        }

        .route-viewer__footer {
            display: flex;
            flex: 0 0 auto;
            justify-content: flex-end;
            padding: 11px 14px;
            border-top: 1px solid var(--border);
            background: #fff;
        }

        .viewer-close-button {
            display: inline-flex;
            min-height: 40px;
            align-items: center;
            justify-content: center;
            gap: 7px;
            border: 0;
            border-radius: 10px;
            padding: 0 15px;
            background: var(--primary);
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }

        @media (max-width: 820px) {
            .page-shell {
                padding: 12px;
                padding-top: max(12px, env(safe-area-inset-top));
                padding-bottom: max(18px, env(safe-area-inset-bottom));
            }

            .page-header {
                align-items: stretch;
                flex-direction: column;
                padding: 15px;
            }

            .back-button {
                width: 100%;
            }

            .summary-grid {
                grid-template-columns: 1fr;
                gap: 8px;
            }

            .summary-card {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding: 12px 14px;
            }

            .summary-card span {
                margin: 0;
            }

            .toolbar {
                align-items: stretch;
                flex-direction: column;
            }

            .search-field {
                width: 100%;
            }

            .table-container,
            .table-scroll {
                overflow: visible;
                border: 0;
                background: transparent;
            }

            table,
            thead,
            tbody,
            tr,
            th,
            td {
                display: block;
                width: 100%;
            }

            table {
                min-width: 0;
            }

            thead {
                position: absolute;
                width: 1px;
                height: 1px;
                overflow: hidden;
                clip: rect(0 0 0 0);
            }

            tbody {
                display: grid;
                gap: 11px;
            }

            tbody tr {
                overflow: hidden;
                border: 1px solid var(--border);
                border-radius: 15px;
                background: var(--surface);
            }

            td {
                display: grid;
                grid-template-columns: minmax(105px, 0.72fr) minmax(0, 1.28fr);
                gap: 10px;
                align-items: start;
                border-bottom: 1px solid #edf0f4;
                padding: 10px 12px;
                text-align: right;
            }

            td::before {
                content: attr(data-label);
                color: var(--muted);
                font-size: 0.64rem;
                font-weight: 700;
                text-align: left;
                text-transform: uppercase;
            }

            td > * {
                min-width: 0;
                justify-self: end;
            }

            .cell-main,
            .cell-sub {
                text-align: right;
            }

            .help-badge,
            .status-badge {
                justify-content: flex-end;
                max-width: 100%;
                white-space: normal;
                text-align: right;
            }

            .route-actions {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                width: 100%;
            }

            .action-button {
                width: 100%;
            }

            .route-viewer {
                align-items: stretch;
                padding: 0;
            }

            .route-viewer__dialog {
                width: 100%;
                height: 100dvh;
                border-radius: 0;
            }

            .route-viewer__header {
                padding-top: max(12px, env(safe-area-inset-top));
            }

            .route-viewer__body {
                display: flex;
                flex-direction: column-reverse;
                overflow-y: auto;
            }

            .route-viewer__details {
                flex: 0 0 auto;
                overflow: visible;
                border-top: 1px solid var(--border);
                border-right: 0;
            }

            .route-viewer__map-wrap {
                flex: 0 0 52dvh;
                min-height: 320px;
            }

            #route-viewer-map {
                min-height: 320px;
            }

            .route-viewer__footer {
                padding-bottom: max(11px, env(safe-area-inset-bottom));
            }
        }

        @media (max-width: 420px) {
            td {
                grid-template-columns: 1fr;
                gap: 5px;
                text-align: left;
            }

            td > * {
                justify-self: start;
            }

            .cell-main,
            .cell-sub,
            .help-badge,
            .status-badge {
                justify-content: flex-start;
                text-align: left;
            }

            .route-actions {
                grid-template-columns: 1fr;
            }

            .viewer-row {
                grid-template-columns: 1fr;
                gap: 3px;
            }

            .route-viewer__subtitle {
                display: none;
            }
        }
    </style>
</head>
<body>
<main class="page-shell">
    <header class="page-header">
        <div class="page-title-wrap">
            <h1 class="page-title">
                <i class="fa-solid fa-route"></i>
                Rotas salvas
            </h1>
            <p class="page-subtitle">
                Consulte e visualize no mapa os trajetos que já foram gravados.
            </p>
        </div>

        <a href="/anexo/gpsemas/index.php" class="back-button">
            <i class="fa-solid fa-plus"></i>
            Registrar nova rota
        </a>
    </header>

    <section class="summary-grid">
        <article class="summary-card">
            <span>Total de rotas</span>
            <strong id="summary-total">0</strong>
        </article>
        <article class="summary-card">
            <span>Distância acumulada</span>
            <strong id="summary-distance">0,00 km</strong>
        </article>
        <article class="summary-card">
            <span>Solicitantes vinculados</span>
            <strong id="summary-requesters">0</strong>
        </article>
    </section>

    <section class="toolbar">
        <label class="search-field">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input
                id="route-search"
                type="search"
                maxlength="100"
                autocomplete="off"
                placeholder="Pesquisar responsável, solicitante, CPF, ajuda ou solicitação"
            >
        </label>
        <span id="result-counter" class="result-counter">Carregando...</span>
    </section>

    <section class="table-container">
        <div class="table-scroll">
            <table aria-label="Rotas GPS salvas">
                <thead>
                <tr>
                    <th>Data / Hora</th>
                    <th>Responsável</th>
                    <th>Solicitação</th>
                    <th>Solicitante</th>
                    <th>CPF solicitante</th>
                    <th>Ajuda</th>
                    <th>Distância</th>
                    <th>Duração</th>
                    <th>Ações</th>
                </tr>
                </thead>
                <tbody id="routes-list">
                <tr>
                    <td colspan="9" class="empty-state">Carregando rotas...</td>
                </tr>
                </tbody>
            </table>
        </div>
    </section>
</main>

<div id="route-viewer" class="route-viewer" aria-hidden="true">
    <div
        class="route-viewer__dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="route-viewer-title"
    >
        <header class="route-viewer__header">
            <div>
                <h2 id="route-viewer-title" class="route-viewer__title">
                    Visualização da rota
                </h2>
                <p id="route-viewer-subtitle" class="route-viewer__subtitle">
                    Trajeto já salvo no banco de dados
                </p>
            </div>

            <button
                id="route-viewer-close"
                type="button"
                class="route-viewer__close"
                aria-label="Fechar"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>
        </header>

        <div class="route-viewer__body">
            <aside id="route-viewer-details" class="route-viewer__details">
                <div class="viewer-loading">
                    Selecione uma rota para visualizar.
                </div>
            </aside>

            <section class="route-viewer__map-wrap">
                <div id="route-viewer-map"></div>
            </section>
        </div>

        <footer class="route-viewer__footer">
            <button
                id="route-viewer-footer-close"
                type="button"
                class="viewer-close-button"
            >
                <i class="fa-solid fa-xmark"></i>
                Fechar visualização
            </button>
        </footer>
    </div>
</div>

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""
></script>

<script>
(function () {
    'use strict';

    var CSRF_TOKEN = <?= json_encode($csrfToken, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    var routesList = document.getElementById('routes-list');
    var searchInput = document.getElementById('route-search');
    var resultCounter = document.getElementById('result-counter');
    var summaryTotal = document.getElementById('summary-total');
    var summaryDistance = document.getElementById('summary-distance');
    var summaryRequesters = document.getElementById('summary-requesters');

    var viewer = document.getElementById('route-viewer');
    var viewerClose = document.getElementById('route-viewer-close');
    var viewerFooterClose = document.getElementById('route-viewer-footer-close');
    var viewerTitle = document.getElementById('route-viewer-title');
    var viewerSubtitle = document.getElementById('route-viewer-subtitle');
    var viewerDetails = document.getElementById('route-viewer-details');

    var allRoutes = [];
    var viewerMap = null;
    var viewerRouteLayer = null;
    var viewerMarkersLayer = null;

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[character];
        });
    }

    function onlyDigits(value) {
        return String(value == null ? '' : value).replace(/\D+/g, '');
    }

    function normalizeText(value, fallback) {
        var text = String(value == null ? '' : value).trim();
        return text !== '' ? text : (fallback || '—');
    }

    function formatCpf(value) {
        var digits = onlyDigits(value).slice(0, 11);

        if (digits.length !== 11) {
            return normalizeText(value);
        }

        return digits.replace(
            /(\d{3})(\d{3})(\d{3})(\d{2})/,
            '$1.$2.$3-$4'
        );
    }

    function formatDateTime(value) {
        var text = String(value || '').trim();
        var match = text.match(
            /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?/
        );

        if (!match) {
            return {
                date: '—',
                time: ''
            };
        }

        return {
            date: match[3] + '/' + match[2] + '/' + match[1],
            time: match[4] + ':' + match[5]
        };
    }

    function formatDuration(milliseconds) {
        var seconds = Math.max(
            0,
            Math.floor(Number(milliseconds || 0) / 1000)
        );

        var hours = Math.floor(seconds / 3600);
        seconds %= 3600;

        var minutes = Math.floor(seconds / 60);
        seconds %= 60;

        return [
            String(hours).padStart(2, '0'),
            String(minutes).padStart(2, '0'),
            String(seconds).padStart(2, '0')
        ].join(':');
    }

    function formatDistance(meters) {
        var number = Number(meters || 0);

        return (number / 1000).toLocaleString('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + ' km';
    }

    function statusClass(status) {
        var normalized = String(status || '').toLowerCase();

        if (
            normalized.indexOf('concl') !== -1
            || normalized.indexOf('final') !== -1
        ) {
            return 'is-done';
        }

        if (
            normalized.indexOf('pend') !== -1
            || normalized.indexOf('aberto') !== -1
            || normalized.indexOf('andamento') !== -1
        ) {
            return 'is-pending';
        }

        return '';
    }

    function routeSearchText(route) {
        return [
            route.id,
            route.nome_responsavel,
            route.cpf_responsavel,
            route.solicitacao_id,
            route.solicitante_nome,
            route.solicitante_cpf,
            route.ajuda_tipo_nome,
            route.endereco_destino,
            route.solicitacao_status
        ].join(' ').toLowerCase();
    }

    function normalizePath(path) {
        if (!Array.isArray(path)) {
            return [];
        }

        return path.map(function (point) {
            var lat = null;
            var lng = null;

            if (Array.isArray(point)) {
                lat = Number(point[0]);
                lng = Number(point[1]);
            } else if (point && typeof point === 'object') {
                lat = Number(point.lat);
                lng = Number(
                    point.lng != null
                        ? point.lng
                        : point.lon
                );
            }

            if (
                !Number.isFinite(lat)
                || !Number.isFinite(lng)
                || lat < -90
                || lat > 90
                || lng < -180
                || lng > 180
            ) {
                return null;
            }

            return [lat, lng];
        }).filter(Boolean);
    }

    function renderSummary() {
        summaryTotal.textContent = String(allRoutes.length);

        var totalDistance = allRoutes.reduce(function (total, route) {
            return total + Number(route.distancia || 0);
        }, 0);

        summaryDistance.textContent = formatDistance(totalDistance);

        var requesters = new Set(
            allRoutes.map(function (route) {
                return onlyDigits(route.solicitante_cpf)
                    || String(route.solicitante_id || '');
            }).filter(Boolean)
        );

        summaryRequesters.textContent = String(requesters.size);
    }

    function renderRoutes(routes) {
        resultCounter.textContent = routes.length
            + ' de '
            + allRoutes.length
            + (allRoutes.length === 1 ? ' rota' : ' rotas');

        if (!routes.length) {
            routesList.innerHTML =
                '<tr><td colspan="9" class="empty-state">'
                + 'Nenhuma rota encontrada.'
                + '</td></tr>';
            return;
        }

        routesList.innerHTML = routes.map(function (route) {
            var dateTime = formatDateTime(route.data_hora);
            var requestNumber = route.solicitacao_id
                ? '#' + route.solicitacao_id
                : '—';

            return '<tr id="row-' + Number(route.id) + '">'
                + '<td data-label="Data / Hora">'
                + '<span class="cell-main">' + escapeHtml(dateTime.date) + '</span>'
                + '<span class="cell-sub">' + escapeHtml(dateTime.time) + '</span>'
                + '</td>'

                + '<td data-label="Responsável">'
                + '<span class="cell-main">'
                + escapeHtml(normalizeText(route.nome_responsavel))
                + '</span>'
                + '<span class="cell-sub">CPF: '
                + escapeHtml(formatCpf(route.cpf_responsavel))
                + '</span></td>'

                + '<td data-label="Solicitação">'
                + '<span class="cell-main">' + escapeHtml(requestNumber) + '</span>'
                + '<span class="status-badge '
                + statusClass(route.solicitacao_status)
                + '">'
                + escapeHtml(normalizeText(route.solicitacao_status, 'Sem status'))
                + '</span></td>'

                + '<td data-label="Solicitante">'
                + '<span class="cell-main">'
                + escapeHtml(normalizeText(route.solicitante_nome))
                + '</span>'
                + '<span class="cell-sub">'
                + escapeHtml(normalizeText(
                    route.endereco_destino,
                    'Endereço não informado'
                ))
                + '</span></td>'

                + '<td data-label="CPF solicitante">'
                + '<span class="cell-main">'
                + escapeHtml(formatCpf(route.solicitante_cpf))
                + '</span></td>'

                + '<td data-label="Ajuda">'
                + '<span class="help-badge">'
                + escapeHtml(normalizeText(
                    route.ajuda_tipo_nome,
                    route.ajuda_tipo_id
                        ? 'Tipo #' + route.ajuda_tipo_id
                        : 'Não informada'
                ))
                + '</span></td>'

                + '<td data-label="Distância">'
                + '<span class="cell-main">'
                + escapeHtml(formatDistance(route.distancia))
                + '</span></td>'

                + '<td data-label="Duração">'
                + '<span class="cell-main">'
                + escapeHtml(formatDuration(route.duracao))
                + '</span></td>'

                + '<td data-label="Ações">'
                + '<div class="route-actions">'
                + '<button type="button" class="action-button view" '
                + 'data-view-id="' + Number(route.id) + '">'
                + '<i class="fa-solid fa-map-location-dot"></i>'
                + ' Visualizar'
                + '</button>'
                + '<button type="button" class="action-button delete" '
                + 'data-delete-id="' + Number(route.id) + '">'
                + '<i class="fa-solid fa-trash"></i>'
                + ' Excluir'
                + '</button>'
                + '</div></td></tr>';
        }).join('');

        Array.prototype.forEach.call(
            routesList.querySelectorAll('[data-view-id]'),
            function (button) {
                button.addEventListener('click', function () {
                    openSavedRoute(Number(button.getAttribute('data-view-id')));
                });
            }
        );

        Array.prototype.forEach.call(
            routesList.querySelectorAll('[data-delete-id]'),
            function (button) {
                button.addEventListener('click', function () {
                    deleteRoute(Number(button.getAttribute('data-delete-id')));
                });
            }
        );
    }

    function applyFilter() {
        var query = searchInput.value.trim().toLowerCase();

        if (query === '') {
            renderRoutes(allRoutes);
            return;
        }

        var digits = onlyDigits(query);

        var filtered = allRoutes.filter(function (route) {
            var haystack = routeSearchText(route);

            if (haystack.indexOf(query) !== -1) {
                return true;
            }

            return digits !== ''
                && onlyDigits(haystack).indexOf(digits) !== -1;
        });

        renderRoutes(filtered);
    }

    function ensureViewerMap() {
        if (viewerMap) {
            return;
        }

        viewerMap = L.map('route-viewer-map', {
            zoomControl: true
        }).setView([-4.089, -63.141], 15);

        L.tileLayer(
            'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            {
                maxZoom: 20,
                attribution: '&copy; OpenStreetMap'
            }
        ).addTo(viewerMap);

        viewerRouteLayer = L.layerGroup().addTo(viewerMap);
        viewerMarkersLayer = L.layerGroup().addTo(viewerMap);
    }

    function viewerRow(label, value) {
        return '<div class="viewer-row">'
            + '<span>' + escapeHtml(label) + '</span>'
            + '<strong>' + escapeHtml(normalizeText(value)) + '</strong>'
            + '</div>';
    }

    function renderViewerDetails(route) {
        var dateTime = formatDateTime(route.data_hora);

        viewerDetails.innerHTML =
            '<section class="viewer-card">'
            + '<h3 class="viewer-card__title">'
            + '<i class="fa-solid fa-user"></i> Atendimento'
            + '</h3>'
            + viewerRow('Solicitante', route.solicitante_nome)
            + viewerRow('CPF', formatCpf(route.solicitante_cpf))
            + viewerRow(
                'Solicitação',
                route.solicitacao_id ? '#' + route.solicitacao_id : '—'
            )
            + viewerRow('Ajuda', route.ajuda_tipo_nome)
            + viewerRow('Status', route.solicitacao_status)
            + viewerRow('Destino', route.endereco_destino)
            + '</section>'

            + '<section class="viewer-card">'
            + '<h3 class="viewer-card__title">'
            + '<i class="fa-solid fa-route"></i> Rota salva'
            + '</h3>'
            + viewerRow('Código', '#' + route.id)
            + viewerRow('Data', dateTime.date)
            + viewerRow('Hora', dateTime.time)
            + viewerRow('Distância', formatDistance(route.distancia))
            + viewerRow('Duração', formatDuration(route.duracao))
            + viewerRow('Pontos GPS', String(
                Array.isArray(route.path) ? route.path.length : 0
            ))
            + '</section>'

            + '<section class="viewer-card">'
            + '<h3 class="viewer-card__title">'
            + '<i class="fa-solid fa-id-badge"></i> Responsável'
            + '</h3>'
            + viewerRow('Nome', route.nome_responsavel)
            + viewerRow('CPF', formatCpf(route.cpf_responsavel))
            + '</section>';
    }

    function drawSavedRoute(route) {
        ensureViewerMap();

        viewerRouteLayer.clearLayers();
        viewerMarkersLayer.clearLayers();

        var points = normalizePath(route.path);

        if (!points.length) {
            viewerMap.setView([-4.089, -63.141], 15);
            return;
        }

        var line = L.polyline(points, {
            weight: 6,
            opacity: 0.9
        }).addTo(viewerRouteLayer);

        L.marker(points[0])
            .bindPopup('Início da rota')
            .addTo(viewerMarkersLayer);

        if (points.length > 1) {
            L.marker(points[points.length - 1])
                .bindPopup('Fim da rota')
                .addTo(viewerMarkersLayer);
        }

        var bounds = line.getBounds();

        if (bounds.isValid()) {
            viewerMap.fitBounds(bounds, {
                padding: [30, 30],
                maxZoom: 18
            });
        } else {
            viewerMap.setView(points[0], 17);
        }

        window.setTimeout(function () {
            viewerMap.invalidateSize();
        }, 180);
    }

    async function openSavedRoute(routeId) {
        viewer.classList.add('is-open');
        viewer.setAttribute('aria-hidden', 'false');
        document.body.classList.add('route-modal-open');

        viewerTitle.textContent = 'Carregando rota #' + routeId;
        viewerSubtitle.textContent = 'Trajeto já salvo no banco de dados';
        viewerDetails.innerHTML =
            '<div class="viewer-loading">'
            + '<div><i class="fa-solid fa-spinner fa-spin"></i><br><br>'
            + 'Carregando trajeto salvo...</div>'
            + '</div>';

        ensureViewerMap();
        viewerRouteLayer.clearLayers();
        viewerMarkersLayer.clearLayers();

        window.setTimeout(function () {
            viewerMap.invalidateSize();
        }, 100);

        try {
            var response = await fetch(
                '/anexo/gpsemas/get_route.php?id=' + encodeURIComponent(routeId),
                {
                    method: 'GET',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }
            );

            var payload = await response.json().catch(function () {
                return null;
            });

            if (
                !response.ok
                || !payload
                || payload.status !== 'success'
            ) {
                throw new Error(
                    payload && payload.message
                        ? payload.message
                        : 'Não foi possível abrir a rota.'
                );
            }

            var route = payload.data;

            viewerTitle.textContent = 'Rota #' + route.id;
            viewerSubtitle.textContent =
                normalizeText(route.solicitante_nome, 'Solicitante')
                + ' • '
                + formatDistance(route.distancia);

            renderViewerDetails(route);
            drawSavedRoute(route);
        } catch (error) {
            viewerTitle.textContent = 'Falha ao abrir a rota';
            viewerDetails.innerHTML =
                '<div class="viewer-loading">'
                + escapeHtml(
                    error && error.message
                        ? error.message
                        : 'Erro inesperado.'
                )
                + '</div>';
        }
    }

    function closeViewer() {
        viewer.classList.remove('is-open');
        viewer.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('route-modal-open');
    }

    async function loadRoutes() {
        routesList.innerHTML =
            '<tr><td colspan="9" class="empty-state">'
            + 'Carregando rotas...'
            + '</td></tr>';

        try {
            var response = await fetch(
                '/anexo/gpsemas/get_routes.php',
                {
                    method: 'GET',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }
            );

            var payload = await response.json().catch(function () {
                return null;
            });

            if (
                !response.ok
                || !payload
                || payload.status !== 'success'
            ) {
                throw new Error(
                    payload && payload.message
                        ? payload.message
                        : 'Não foi possível carregar as rotas.'
                );
            }

            allRoutes = Array.isArray(payload.data)
                ? payload.data
                : [];

            renderSummary();
            applyFilter();
        } catch (error) {
            resultCounter.textContent = 'Erro ao carregar';
            routesList.innerHTML =
                '<tr><td colspan="9" class="empty-state">'
                + escapeHtml(
                    error && error.message
                        ? error.message
                        : 'Erro de conexão.'
                )
                + '</td></tr>';
        }
    }

    async function deleteRoute(routeId) {
        if (!Number.isInteger(routeId) || routeId <= 0) {
            return;
        }

        if (!window.confirm('Excluir esta rota permanentemente?')) {
            return;
        }

        var row = document.getElementById('row-' + routeId);

        if (row) {
            row.classList.add('loading-row');
        }

        try {
            var response = await fetch(
                '/anexo/gpsemas/delete_route.php',
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        id: routeId,
                        csrf_token: CSRF_TOKEN
                    })
                }
            );

            var payload = await response.json().catch(function () {
                return null;
            });

            if (
                !response.ok
                || !payload
                || payload.status !== 'success'
            ) {
                throw new Error(
                    payload && payload.message
                        ? payload.message
                        : 'Não foi possível excluir a rota.'
                );
            }

            allRoutes = allRoutes.filter(function (route) {
                return Number(route.id) !== routeId;
            });

            renderSummary();
            applyFilter();
        } catch (error) {
            if (row) {
                row.classList.remove('loading-row');
            }

            window.alert(
                error && error.message
                    ? error.message
                    : 'Erro ao excluir a rota.'
            );
        }
    }

    viewerClose.addEventListener('click', closeViewer);
    viewerFooterClose.addEventListener('click', closeViewer);

    viewer.addEventListener('click', function (event) {
        if (event.target === viewer) {
            closeViewer();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (
            event.key === 'Escape'
            && viewer.classList.contains('is-open')
        ) {
            closeViewer();
        }
    });

    searchInput.addEventListener('input', applyFilter);
    document.addEventListener('DOMContentLoaded', loadRoutes);
})();
</script>
</body>
</html>
