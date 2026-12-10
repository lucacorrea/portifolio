<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../dist/auth/authGuard.php';
auth_guard();
header('Cache-Control: no-store, private');

$cpfResponsavel = isset($_SESSION['cpf'])
    ? (string) $_SESSION['cpf']
    : '000.000.000-00';

$nomeResponsavel = isset($_SESSION['user_nome'])
    ? (string) $_SESSION['user_nome']
    : 'Visitante';

if (empty($_SESSION['gps_rota_csrf'])) {
    $_SESSION['gps_rota_csrf'] = bin2hex(random_bytes(32));
}

$gpsRotaCsrf = (string) $_SESSION['gps_rota_csrf'];

$initialSelection = null;

if (!empty($_SESSION['gps_rota_solicitacao_id'])) {
    $initialSelection = array(
        'solicitacao_id' => (int) $_SESSION['gps_rota_solicitacao_id'],
        'solicitante_id' => isset($_SESSION['gps_rota_solicitante_id'])
            ? (int) $_SESSION['gps_rota_solicitante_id']
            : null,
        'nome' => isset($_SESSION['gps_rota_solicitante_nome'])
            ? (string) $_SESSION['gps_rota_solicitante_nome']
            : '',
        'cpf' => isset($_SESSION['gps_rota_solicitante_cpf'])
            ? (string) $_SESSION['gps_rota_solicitante_cpf']
            : '',
        'ajuda_tipo_id' => isset($_SESSION['gps_rota_ajuda_tipo_id'])
            ? (int) $_SESSION['gps_rota_ajuda_tipo_id']
            : null,
        'ajuda_tipo_nome' => isset($_SESSION['gps_rota_ajuda_tipo_nome'])
            ? (string) $_SESSION['gps_rota_ajuda_tipo_nome']
            : '',
        'endereco_destino' => isset($_SESSION['gps_rota_endereco_destino'])
            ? (string) $_SESSION['gps_rota_endereco_destino']
            : '',
        'status' => isset($_SESSION['gps_rota_solicitacao_status'])
            ? (string) $_SESSION['gps_rota_solicitacao_status']
            : ''
    );
}

$assetVersion = '20260727-1';

if (is_file(__DIR__ . '/style.css')) {
    $assetVersion = (string) filemtime(__DIR__ . '/style.css');
}

$scriptVersion = '20260727-1';

if (is_file(__DIR__ . '/script.js')) {
    $scriptVersion = (string) filemtime(__DIR__ . '/script.js');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <base href="/anexo/gpsemas/">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover"
    >
    <title>GPS Rota ANEXO</title>

    <link rel="manifest" href="/anexo/gpsemas/manifest.json?v=14">
    <link rel="apple-touch-icon" href="/anexo/gpsemas/icons/icon-192.png">
    <link rel="stylesheet" href="/anexo/gpsemas/pwa.css">
    <meta name="theme-color" content="#3a57e8">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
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
    <link
        rel="stylesheet"
        href="/anexo/gpsemas/style.css?v=<?= htmlspecialchars($assetVersion, ENT_QUOTES, 'UTF-8') ?>"
    >

    <style>
        body.modal-open {
            overflow: hidden;
        }

        /* DESTINO SELECIONADO */
        .route-destination {
            display: none;
            margin-top: 12px;
            overflow: hidden;
            border: 1px solid rgba(58, 87, 232, 0.18);
            border-radius: 15px;
            background: #f3f6ff;
        }

        .route-destination.is-visible {
            display: block;
        }

        .route-destination__header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            padding: 12px;
            border-bottom: 1px solid rgba(58, 87, 232, 0.12);
        }

        .route-destination__heading {
            display: flex;
            min-width: 0;
            align-items: flex-start;
            gap: 9px;
        }

        .route-destination__icon {
            display: inline-flex;
            flex: 0 0 34px;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: #dfe7ff;
            color: #3a57e8;
        }

        .route-destination__label {
            display: block;
            margin-bottom: 3px;
            color: #3a57e8;
            font-size: 0.63rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .route-destination__name {
            display: block;
            overflow-wrap: anywhere;
            color: #1f2937;
            font-size: 0.88rem;
            font-weight: 700;
            line-height: 1.35;
        }

        .route-destination__change {
            display: inline-flex;
            flex: 0 0 auto;
            min-height: 34px;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border: 1px solid #dce3f4;
            border-radius: 9px;
            padding: 0 9px;
            background: #fff;
            color: #3a57e8;
            font-size: 0.68rem;
            font-weight: 700;
            cursor: pointer;
        }

        .route-destination__body {
            display: grid;
            gap: 0;
        }

        .route-destination__row {
            display: grid;
            grid-template-columns: 88px minmax(0, 1fr);
            gap: 9px;
            align-items: start;
            padding: 9px 12px;
            border-bottom: 1px solid rgba(58, 87, 232, 0.09);
        }

        .route-destination__row:last-child {
            border-bottom: 0;
        }

        .route-destination__row span {
            color: #778196;
            font-size: 0.62rem;
            font-weight: 700;
            letter-spacing: 0.025em;
            text-transform: uppercase;
        }

        .route-destination__row strong {
            min-width: 0;
            overflow-wrap: anywhere;
            color: #263247;
            font-size: 0.73rem;
            font-weight: 650;
            line-height: 1.42;
        }

        /* MODAL */
        .request-modal {
            position: fixed;
            inset: 0;
            z-index: 5000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
            background: rgba(15, 23, 42, 0.68);
            backdrop-filter: blur(5px);
        }

        .request-modal.is-open {
            display: flex;
        }

        .request-modal__dialog {
            display: flex;
            width: min(1180px, 100%);
            height: min(820px, calc(100dvh - 36px));
            min-height: 0;
            flex-direction: column;
            overflow: hidden;
            border-radius: 22px;
            background: #fff;
            box-shadow: 0 28px 80px rgba(15, 23, 42, 0.34);
        }

        .request-modal__header {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 17px 19px;
            border-bottom: 1px solid #e5e7eb;
        }

        .request-modal__title {
            margin: 0;
            color: #1f2937;
            font-size: 1.12rem;
        }

        .request-modal__subtitle {
            margin: 4px 0 0;
            color: #6b7280;
            font-size: 0.78rem;
            line-height: 1.45;
        }

        .request-modal__close {
            display: inline-flex;
            flex: 0 0 40px;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border: 1px solid #e5e7eb;
            border-radius: 11px;
            background: #fff;
            color: #4b5563;
            cursor: pointer;
        }

        .request-modal__body {
            display: grid;
            flex: 1 1 auto;
            grid-template-columns: minmax(330px, 0.92fr) minmax(420px, 1.08fr);
            min-height: 0;
            overflow: hidden;
            background: #f6f8fc;
        }

        .request-modal__list-pane,
        .request-modal__detail-pane {
            min-width: 0;
            min-height: 0;
            overflow: hidden;
        }

        .request-modal__list-pane {
            display: flex;
            flex-direction: column;
            border-right: 1px solid #e5e7eb;
            background: #fff;
        }

        .request-search {
            flex: 0 0 auto;
            padding: 14px;
            border-bottom: 1px solid #e5e7eb;
        }

        .request-search__field {
            position: relative;
        }

        .request-search__field > i {
            position: absolute;
            top: 50%;
            left: 13px;
            color: #94a3b8;
            transform: translateY(-50%);
            pointer-events: none;
        }

        .request-search__input {
            width: 100%;
            min-height: 46px;
            border: 1px solid #cfd6e3;
            border-radius: 12px;
            padding: 0 42px;
            outline: none;
            background: #fff;
            color: #1f2937;
        }

        .request-search__input:focus {
            border-color: #3a57e8;
            box-shadow: 0 0 0 4px rgba(58, 87, 232, 0.12);
        }

        .request-search__clear {
            position: absolute;
            top: 50%;
            right: 8px;
            display: none;
            width: 31px;
            height: 31px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: #64748b;
            transform: translateY(-50%);
            cursor: pointer;
        }

        .request-search__clear.is-visible {
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .request-search__hint {
            margin: 8px 2px 0;
            color: #6b7280;
            font-size: 0.68rem;
            line-height: 1.4;
        }

        .request-results {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            padding: 10px;
            overscroll-behavior: contain;
        }

        .request-results__summary {
            margin: 2px 3px 9px;
            color: #6b7280;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .request-card {
            width: 100%;
            margin-bottom: 9px;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 12px;
            background: #fff;
            color: inherit;
            text-align: left;
            cursor: pointer;
        }

        .request-card.is-selected {
            border-color: #3a57e8;
            box-shadow: 0 0 0 3px rgba(58, 87, 232, 0.11);
        }

        .request-card__head {
            display: grid;
            grid-template-columns: 42px minmax(0, 1fr) auto;
            gap: 10px;
            align-items: start;
        }

        .request-avatar {
            display: flex;
            width: 42px;
            height: 42px;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: 11px;
            background: #eef2ff;
            color: #3a57e8;
            font-weight: 700;
        }

        .request-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .request-card__main {
            min-width: 0;
        }

        .request-card__name {
            display: block;
            overflow: hidden;
            color: #1f2937;
            font-size: 0.84rem;
            font-weight: 700;
            line-height: 1.35;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .request-card__identification {
            display: block;
            margin-top: 3px;
            color: #6b7280;
            font-size: 0.68rem;
            line-height: 1.42;
        }

        .request-card__meta {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 8px;
            margin-top: 9px;
            padding-top: 9px;
            border-top: 1px solid #eef1f5;
            color: #586476;
            font-size: 0.68rem;
        }

        .request-card__address {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            padding: 4px 8px;
            font-size: 0.62rem;
            font-weight: 700;
            line-height: 1.2;
            white-space: nowrap;
        }

        .status-badge--open {
            background: #e8f1ff;
            color: #2458b8;
        }

        .status-badge--pending {
            background: #fff5d6;
            color: #8a6100;
        }

        .status-badge--done {
            background: #e8f7ee;
            color: #137a40;
        }

        .status-badge--cancelled {
            background: #fdebed;
            color: #b42334;
        }

        .status-badge--neutral {
            background: #eef1f5;
            color: #526071;
        }

        .request-modal__detail-pane {
            display: flex;
            flex-direction: column;
        }

        .request-detail-mobile-header {
            display: none;
            flex: 0 0 auto;
            align-items: center;
            gap: 9px;
            padding: 10px 12px;
            border-bottom: 1px solid #e5e7eb;
            background: #fff;
        }

        .request-detail-mobile-back {
            display: inline-flex;
            min-height: 36px;
            align-items: center;
            gap: 7px;
            border: 1px solid #e5e7eb;
            border-radius: 9px;
            padding: 0 10px;
            background: #fff;
            color: #3a57e8;
            font-size: 0.72rem;
            font-weight: 700;
        }

        .request-details {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            padding: 16px;
            overscroll-behavior: contain;
        }

        .request-state {
            display: flex;
            min-height: 220px;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            color: #6b7280;
            text-align: center;
        }

        .request-state__content {
            max-width: 300px;
        }

        .request-state__icon {
            display: flex;
            width: 56px;
            height: 56px;
            margin: 0 auto 12px;
            align-items: center;
            justify-content: center;
            border-radius: 17px;
            background: #eef2ff;
            color: #3a57e8;
            font-size: 1.3rem;
        }

        .request-state__title {
            margin: 0 0 5px;
            color: #1f2937;
            font-size: 0.86rem;
            font-weight: 700;
        }

        .request-state__text {
            margin: 0;
            font-size: 0.73rem;
            line-height: 1.5;
        }

        .request-profile {
            display: flex;
            align-items: center;
            gap: 13px;
            margin-bottom: 12px;
            border: 1px solid #e5e7eb;
            border-radius: 15px;
            padding: 13px;
            background: #fff;
        }

        .request-profile .request-avatar {
            flex: 0 0 66px;
            width: 66px;
            height: 66px;
            border-radius: 16px;
            font-size: 1.2rem;
        }

        .request-profile__identity {
            min-width: 0;
        }

        .request-profile__name {
            margin: 0;
            overflow-wrap: anywhere;
            color: #1f2937;
            font-size: 0.98rem;
        }

        .request-profile__cpf {
            margin: 4px 0 7px;
            color: #6b7280;
            font-size: 0.74rem;
        }

        .request-section {
            margin-bottom: 12px;
            overflow: hidden;
            border: 1px solid #e5e7eb;
            border-radius: 15px;
            background: #fff;
        }

        .request-section__title {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            padding: 11px 13px;
            border-bottom: 1px solid #eef1f5;
            color: #1f2937;
            font-size: 0.76rem;
        }

        .request-section__title i {
            color: #3a57e8;
        }

        .request-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .request-detail-item {
            min-width: 0;
            padding: 11px 13px;
            border-right: 1px solid #eef1f5;
            border-bottom: 1px solid #eef1f5;
        }

        .request-detail-item:nth-child(2n) {
            border-right: 0;
        }

        .request-detail-item--full {
            grid-column: 1 / -1;
            border-right: 0;
        }

        .request-detail-item__label {
            display: block;
            margin-bottom: 4px;
            color: #8892a0;
            font-size: 0.61rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        .request-detail-item__value {
            display: block;
            overflow-wrap: anywhere;
            color: #263247;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1.48;
        }

        .request-modal__footer {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: flex-end;
            gap: 9px;
            padding: 12px 16px;
            border-top: 1px solid #e5e7eb;
            background: #fff;
        }

        .request-modal__button {
            display: inline-flex;
            min-height: 42px;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 1px solid transparent;
            border-radius: 10px;
            padding: 0 15px;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
        }

        .request-modal__button--secondary {
            border-color: #e5e7eb;
            background: #fff;
            color: #4b5563;
        }

        .request-modal__button--primary {
            background: #3a57e8;
            color: #fff;
        }

        .request-modal__button:disabled {
            cursor: not-allowed;
            opacity: 0.45;
        }

        .request-toast {
            position: fixed;
            top: max(16px, env(safe-area-inset-top));
            left: 50%;
            z-index: 7000;
            display: none;
            width: min(430px, calc(100% - 24px));
            border-radius: 12px;
            padding: 12px 14px;
            background: #111827;
            color: #fff;
            box-shadow: 0 14px 35px rgba(15, 23, 42, 0.28);
            font-size: 0.76rem;
            font-weight: 600;
            text-align: center;
            transform: translateX(-50%);
        }

        .request-toast.is-visible {
            display: block;
        }

        @media (max-width: 760px) {
            .request-modal {
                align-items: stretch;
                padding: 0;
            }

            .request-modal__dialog {
                width: 100%;
                height: 100dvh;
                border-radius: 0;
            }

            .request-modal__header {
                padding: max(12px, env(safe-area-inset-top)) 12px 11px;
            }

            .request-modal__title {
                font-size: 1rem;
            }

            .request-modal__subtitle {
                font-size: 0.69rem;
            }

            .request-modal__body {
                display: block;
                position: relative;
                overflow: hidden;
            }

            .request-modal__list-pane,
            .request-modal__detail-pane {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                transition: transform 0.22s ease;
            }

            .request-modal__list-pane {
                border-right: 0;
                transform: translateX(0);
            }

            .request-modal__detail-pane {
                background: #f6f8fc;
                transform: translateX(100%);
            }

            .request-modal.is-detail-step .request-modal__list-pane {
                transform: translateX(-100%);
            }

            .request-modal.is-detail-step .request-modal__detail-pane {
                transform: translateX(0);
            }

            .request-detail-mobile-header {
                display: flex;
            }

            .request-search {
                padding: 10px;
            }

            .request-results {
                padding: 8px;
            }

            .request-card {
                padding: 10px;
            }

            .request-card__head {
                grid-template-columns: 40px minmax(0, 1fr);
            }

            .request-card__head > .status-badge {
                grid-column: 2;
                justify-self: start;
            }

            .request-card__meta {
                grid-template-columns: 1fr;
            }

            .request-card__address {
                white-space: normal;
            }

            .request-details {
                padding: 10px 10px 20px;
            }

            .request-detail-grid {
                grid-template-columns: 1fr;
            }

            .request-detail-item,
            .request-detail-item:nth-child(2n) {
                border-right: 0;
            }

            .request-detail-item--full {
                grid-column: auto;
            }

            .request-modal__footer {
                display: grid;
                grid-template-columns: minmax(0, 0.72fr) minmax(0, 1.28fr);
                gap: 8px;
                padding: 10px 10px max(10px, env(safe-area-inset-bottom));
            }

            .request-modal__button {
                width: 100%;
                min-width: 0;
                padding: 0 8px;
            }

            .route-destination__row {
                grid-template-columns: 82px minmax(0, 1fr);
            }
        }

        @media (max-width: 390px) {
            .request-modal__subtitle {
                display: none;
            }

            .request-modal__footer {
                grid-template-columns: 1fr;
            }

            .route-destination__header {
                display: grid;
                grid-template-columns: 1fr;
            }

            .route-destination__change {
                width: 100%;
            }

            .route-destination__row {
                grid-template-columns: 1fr;
                gap: 3px;
            }
        }
    
        /* =====================================================
         * LAYOUT RESPONSIVO DO MAPA
         * Em celular/tablet:
         * - menu inferior vira menu hambúrguer;
         * - painel GPS vira um painel inferior compacto;
         * - detalhes do destino ficam recolhidos por padrão.
         * ===================================================== */
        .mobile-menu-button,
        .mobile-menu-backdrop,
        .mobile-menu-drawer,
        .route-destination__toggle {
            display: none;
        }

        .route-destination__actions {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 7px;
        }

        @media (max-width: 900px) {
            body.mobile-menu-open {
                overflow: hidden;
            }

            .bottom-nav {
                display: none !important;
            }

            .mobile-menu-button {
                position: fixed;
                top: max(12px, env(safe-area-inset-top));
                right: 12px;
                z-index: 1800;
                display: inline-flex;
                width: 46px;
                height: 46px;
                align-items: center;
                justify-content: center;
                border: 1px solid rgba(255, 255, 255, 0.9);
                border-radius: 14px;
                background: rgba(255, 255, 255, 0.96);
                color: #334155;
                box-shadow: 0 10px 28px rgba(15, 23, 42, 0.2);
                backdrop-filter: blur(14px);
                cursor: pointer;
            }

            .mobile-menu-button i {
                font-size: 1rem;
            }

            .mobile-menu-backdrop {
                position: fixed;
                inset: 0;
                z-index: 1900;
                display: block;
                visibility: hidden;
                background: rgba(15, 23, 42, 0.48);
                opacity: 0;
                transition:
                    opacity 0.2s ease,
                    visibility 0.2s ease;
                backdrop-filter: blur(3px);
            }

            .mobile-menu-backdrop.is-open {
                visibility: visible;
                opacity: 1;
            }

            .mobile-menu-drawer {
                position: fixed;
                top: 0;
                right: 0;
                bottom: 0;
                z-index: 2000;
                display: flex;
                width: min(330px, 86vw);
                flex-direction: column;
                border-left: 1px solid #e5e7eb;
                padding:
                    max(16px, env(safe-area-inset-top))
                    14px
                    max(16px, env(safe-area-inset-bottom));
                background: #ffffff;
                box-shadow: -18px 0 50px rgba(15, 23, 42, 0.22);
                transform: translateX(105%);
                transition: transform 0.24s ease;
            }

            .mobile-menu-drawer.is-open {
                transform: translateX(0);
            }

            .mobile-menu-drawer__header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                margin-bottom: 16px;
                padding: 3px 3px 14px;
                border-bottom: 1px solid #e5e7eb;
            }

            .mobile-menu-drawer__eyebrow,
            .mobile-menu-drawer__title {
                display: block;
            }

            .mobile-menu-drawer__eyebrow {
                margin-bottom: 3px;
                color: #3a57e8;
                font-size: 0.62rem;
                font-weight: 700;
                letter-spacing: 0.05em;
                text-transform: uppercase;
            }

            .mobile-menu-drawer__title {
                color: #1f2937;
                font-size: 1.05rem;
            }

            .mobile-menu-drawer__close {
                display: inline-flex;
                width: 40px;
                height: 40px;
                align-items: center;
                justify-content: center;
                border: 1px solid #e5e7eb;
                border-radius: 11px;
                background: #ffffff;
                color: #475569;
                cursor: pointer;
            }

            .mobile-menu-drawer__nav {
                display: grid;
                gap: 8px;
            }

            .mobile-menu-drawer__item {
                display: grid;
                grid-template-columns: 42px minmax(0, 1fr);
                gap: 11px;
                align-items: center;
                min-height: 62px;
                border: 1px solid #e5e7eb;
                border-radius: 14px;
                padding: 9px 11px;
                background: #ffffff;
                color: #334155;
                text-decoration: none;
            }

            .mobile-menu-drawer__item.is-active {
                border-color: rgba(58, 87, 232, 0.24);
                background: #f1f4ff;
                color: #2942c7;
            }

            .mobile-menu-drawer__icon {
                display: inline-flex;
                width: 42px;
                height: 42px;
                align-items: center;
                justify-content: center;
                border-radius: 12px;
                background: #eef2ff;
                color: #3a57e8;
            }

            .mobile-menu-drawer__item strong,
            .mobile-menu-drawer__item small {
                display: block;
            }

            .mobile-menu-drawer__item strong {
                margin-bottom: 3px;
                font-size: 0.8rem;
            }

            .mobile-menu-drawer__item small {
                color: #7c8798;
                font-size: 0.66rem;
                line-height: 1.35;
            }

            .mobile-menu-drawer__footer {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 7px;
                margin-top: auto;
                border-top: 1px solid #e5e7eb;
                padding-top: 14px;
                color: #7c8798;
                font-size: 0.67rem;
                font-weight: 600;
            }

            /*
             * O painel GPS passa para a parte inferior,
             * exatamente na região antes ocupada pelo menu.
             */
            .ui-overlay {
                top: auto !important;
                right: 8px !important;
                bottom: max(8px, env(safe-area-inset-bottom)) !important;
                left: 8px !important;
                width: auto !important;
            }

            #main-controls-panel {
                width: 100%;
                max-height: min(48dvh, 430px) !important;
                overflow-x: hidden;
                overflow-y: auto;
                border-radius: 18px !important;
                padding: 10px !important;
                box-shadow: 0 14px 38px rgba(15, 23, 42, 0.24);
                scrollbar-width: thin;
            }

            #main-controls-panel::before {
                content: '';
                display: block;
                width: 42px;
                height: 4px;
                margin: 0 auto 8px;
                border-radius: 999px;
                background: #d7dce5;
            }

            #main-controls-panel .header {
                margin-bottom: 8px;
            }

            #main-controls-panel .header h1 {
                font-size: 0.95rem;
            }

            #gps-accuracy {
                font-size: 0.61rem !important;
            }

            #main-controls-panel .stats-grid {
                gap: 7px;
                margin-bottom: 8px;
            }

            #main-controls-panel .stat-item {
                gap: 7px;
                min-height: 48px;
                border-radius: 11px;
                padding: 7px 8px;
            }

            #main-controls-panel .stat-item > i {
                flex-basis: 30px;
                width: 30px;
                height: 30px;
                border-radius: 9px;
                font-size: 0.8rem;
            }

            #main-controls-panel .stat-content .label {
                font-size: 0.57rem;
            }

            #main-controls-panel .stat-content .value {
                font-size: 0.82rem;
            }

            #main-controls-panel .controls {
                gap: 7px;
            }

            #main-controls-panel .btn {
                min-height: 39px;
                border-radius: 10px;
                padding: 0 9px;
                font-size: 0.75rem;
            }

            #main-controls-panel .log-message {
                margin-top: 7px;
                font-size: 0.65rem;
                line-height: 1.35;
            }

            #main-controls-panel .route-destination {
                margin-top: 8px;
                border-radius: 13px;
            }

            #main-controls-panel .route-destination__header {
                align-items: center;
                gap: 7px;
                padding: 8px;
            }

            #main-controls-panel .route-destination__heading {
                gap: 7px;
            }

            #main-controls-panel .route-destination__icon {
                flex-basis: 30px;
                width: 30px;
                height: 30px;
                border-radius: 9px;
                font-size: 0.76rem;
            }

            #main-controls-panel .route-destination__label {
                font-size: 0.55rem;
            }

            #main-controls-panel .route-destination__name {
                max-width: 42vw;
                overflow: hidden;
                font-size: 0.74rem;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .route-destination__actions {
                gap: 5px;
            }

            .route-destination__toggle {
                display: inline-flex;
                min-height: 32px;
                align-items: center;
                justify-content: center;
                gap: 5px;
                border: 1px solid #dce3f4;
                border-radius: 9px;
                padding: 0 8px;
                background: #ffffff;
                color: #475569;
                font-size: 0.62rem;
                font-weight: 700;
                cursor: pointer;
            }

            #main-controls-panel .route-destination__change {
                min-height: 32px;
                padding: 0 8px;
                font-size: 0.62rem;
            }

            #main-controls-panel .route-destination__body {
                display: none;
            }

            #main-controls-panel .route-destination.is-expanded
            .route-destination__body {
                display: grid;
            }

            #main-controls-panel .route-destination__row {
                grid-template-columns: 76px minmax(0, 1fr);
                gap: 7px;
                padding: 7px 9px;
            }

            #main-controls-panel .route-destination__row span {
                font-size: 0.55rem;
            }

            #main-controls-panel .route-destination__row strong {
                font-size: 0.66rem;
            }

            /*
             * O mapa continua ocupando toda a tela.
             * Apenas os controles ficam sobrepostos na parte inferior.
             */
            #map {
                inset: 0;
            }
        }

        @media (max-width: 480px) {
            #main-controls-panel {
                max-height: min(50dvh, 420px) !important;
            }

            #main-controls-panel .route-destination__name {
                max-width: 34vw;
            }

            .route-destination__toggle span {
                display: none;
            }

            .route-destination__toggle {
                width: 32px;
                padding: 0;
            }
        }

        @media (max-width: 360px) {
            #main-controls-panel {
                padding: 8px !important;
            }

            #main-controls-panel .route-destination__name {
                max-width: 30vw;
            }

            #main-controls-panel .controls {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-height: 700px) and (max-width: 900px) {
            #main-controls-panel {
                max-height: 44dvh !important;
            }

            #main-controls-panel .route-destination__body {
                font-size: 0.62rem;
            }
        }

    
        /* =====================================================
         * MENU PRINCIPAL — SOMENTE HAMBÚRGUER
         * O menu inferior foi removido do HTML.
         * Este bloco é intencionalmente o último do <style>.
         * ===================================================== */
        .bottom-nav {
            display: none !important;
        }

        .mobile-menu-button {
            position: fixed !important;
            top: max(14px, env(safe-area-inset-top)) !important;
            right: 14px !important;
            left: auto !important;
            bottom: auto !important;
            z-index: 5800 !important;
            display: inline-flex !important;
            width: 48px !important;
            height: 48px !important;
            align-items: center !important;
            justify-content: center !important;
            border: 1px solid rgba(255, 255, 255, 0.94) !important;
            border-radius: 15px !important;
            padding: 0 !important;
            background: rgba(255, 255, 255, 0.97) !important;
            color: #334155 !important;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.24) !important;
            opacity: 1 !important;
            visibility: visible !important;
            transform: none !important;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            cursor: pointer;
        }

        .mobile-menu-button:hover {
            border-color: rgba(58, 87, 232, 0.28) !important;
            color: #3a57e8 !important;
        }

        .mobile-menu-button:focus-visible {
            outline: 3px solid rgba(58, 87, 232, 0.24);
            outline-offset: 2px;
        }

        .mobile-menu-button i {
            font-size: 1.05rem !important;
            pointer-events: none;
        }

        .mobile-menu-backdrop {
            position: fixed !important;
            inset: 0 !important;
            z-index: 5900 !important;
            display: block !important;
            visibility: hidden !important;
            background: rgba(15, 23, 42, 0.52) !important;
            opacity: 0 !important;
            transition: opacity 0.2s ease, visibility 0.2s ease;
            backdrop-filter: blur(3px);
            -webkit-backdrop-filter: blur(3px);
            pointer-events: none;
        }

        .mobile-menu-backdrop.is-open {
            visibility: visible !important;
            opacity: 1 !important;
            pointer-events: auto;
        }

        .mobile-menu-drawer {
            position: fixed !important;
            top: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            left: auto !important;
            z-index: 6000 !important;
            display: flex !important;
            width: min(360px, 88vw) !important;
            height: 100dvh !important;
            flex-direction: column !important;
            overflow-y: auto !important;
            border-left: 1px solid #e5e7eb !important;
            padding:
                max(18px, env(safe-area-inset-top))
                15px
                max(18px, env(safe-area-inset-bottom)) !important;
            background: #ffffff !important;
            box-shadow: -20px 0 55px rgba(15, 23, 42, 0.26) !important;
            opacity: 1 !important;
            visibility: visible !important;
            transform: translateX(105%) !important;
            transition: transform 0.24s ease !important;
        }

        .mobile-menu-drawer.is-open {
            transform: translateX(0) !important;
        }

        .mobile-menu-drawer__header {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 12px !important;
            margin-bottom: 16px !important;
            padding: 3px 3px 14px !important;
            border-bottom: 1px solid #e5e7eb !important;
        }

        .mobile-menu-drawer__eyebrow,
        .mobile-menu-drawer__title,
        .mobile-menu-drawer__item strong,
        .mobile-menu-drawer__item small {
            display: block !important;
        }

        .mobile-menu-drawer__eyebrow {
            margin-bottom: 3px !important;
            color: #3a57e8 !important;
            font-size: 0.63rem !important;
            font-weight: 700 !important;
            letter-spacing: 0.05em !important;
            text-transform: uppercase !important;
        }

        .mobile-menu-drawer__title {
            color: #1f2937 !important;
            font-size: 1.08rem !important;
        }

        .mobile-menu-drawer__close {
            display: inline-flex !important;
            width: 42px !important;
            height: 42px !important;
            flex: 0 0 42px !important;
            align-items: center !important;
            justify-content: center !important;
            border: 1px solid #e5e7eb !important;
            border-radius: 12px !important;
            padding: 0 !important;
            background: #ffffff !important;
            color: #475569 !important;
            cursor: pointer;
        }

        .mobile-menu-drawer__nav {
            display: grid !important;
            gap: 9px !important;
        }

        .mobile-menu-drawer__item {
            display: grid !important;
            grid-template-columns: 44px minmax(0, 1fr) !important;
            gap: 11px !important;
            align-items: center !important;
            min-height: 66px !important;
            border: 1px solid #e5e7eb !important;
            border-radius: 15px !important;
            padding: 10px 12px !important;
            background: #ffffff !important;
            color: #334155 !important;
            text-decoration: none !important;
        }

        .mobile-menu-drawer__item:hover,
        .mobile-menu-drawer__item.is-active {
            border-color: rgba(58, 87, 232, 0.25) !important;
            background: #f1f4ff !important;
            color: #2942c7 !important;
        }

        .mobile-menu-drawer__icon {
            display: inline-flex !important;
            width: 44px !important;
            height: 44px !important;
            align-items: center !important;
            justify-content: center !important;
            border-radius: 12px !important;
            background: #eef2ff !important;
            color: #3a57e8 !important;
        }

        .mobile-menu-drawer__item strong {
            margin-bottom: 3px !important;
            font-size: 0.81rem !important;
        }

        .mobile-menu-drawer__item small {
            color: #7c8798 !important;
            font-size: 0.67rem !important;
            line-height: 1.38 !important;
        }

        .mobile-menu-drawer__footer {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 7px !important;
            margin-top: auto !important;
            border-top: 1px solid #e5e7eb !important;
            padding-top: 15px !important;
            color: #7c8798 !important;
            font-size: 0.68rem !important;
            font-weight: 600 !important;
        }

        body.mobile-menu-open {
            overflow: hidden !important;
        }

        @media (max-width: 480px) {
            .mobile-menu-button {
                top: max(10px, env(safe-area-inset-top)) !important;
                right: 10px !important;
                width: 44px !important;
                height: 44px !important;
                border-radius: 13px !important;
            }

            .mobile-menu-drawer {
                width: min(330px, 90vw) !important;
            }
        }

    
        /* =====================================================
         * AJUSTE DO PAINEL GPS EM RELAÇÃO AO ZOOM DO LEAFLET
         * Afasta o painel dos botões + e - em telas maiores.
         * No mobile, o posicionamento inferior continua preservado.
         * ===================================================== */
        @media (min-width: 901px) {
            .ui-overlay {
                left: 72px !important;
            }
        }

    
        /* =====================================================
         * MODAL ABERTA — OCULTA TOTALMENTE O MENU HAMBÚRGUER
         * Evita que o botão ou o drawer apareçam sobre a seleção.
         * ===================================================== */
        body.modal-open .mobile-menu-button,
        body.modal-open .mobile-menu-backdrop,
        body.modal-open .mobile-menu-drawer {
            display: none !important;
            visibility: hidden !important;
            opacity: 0 !important;
            pointer-events: none !important;
        }

    
        /* =====================================================
         * MARCADOR GPS COM ÍCONE DE CARRO
         * ===================================================== */
        .gps-car-marker {
            background: transparent !important;
            border: 0 !important;
        }

        .gps-car-marker__wrapper {
            position: relative;
            width: 30px;
            height: 30px;
            transform-origin: 50% 50%;
            transition: transform 0.28s linear;
            will-change: transform;
        }

        .gps-car-marker__pulse {
            position: absolute;
            inset: 1px;
            border-radius: 50%;
            background: rgba(58, 87, 232, 0.18);
            animation: gpsCarPulse 1.8s ease-out infinite;
        }

        .gps-car-marker__body {
            position: absolute;
            inset: 3px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
            border-radius: 50%;
            background: #3a57e8;
            color: #ffffff;
            box-shadow:
                0 4px 12px rgba(15, 23, 42, 0.28),
                0 0 0 1px rgba(58, 87, 232, 0.18);
        }

        .gps-car-marker__body i {
            font-size: 11px;
            transform: translateY(-0.5px);
        }

        .gps-car-marker__direction {
            position: absolute;
            top: -2px;
            left: 50%;
            width: 0;
            height: 0;
            border-right: 3px solid transparent;
            border-bottom: 5px solid #3a57e8;
            border-left: 3px solid transparent;
            transform: translateX(-50%);
            filter: drop-shadow(0 1px 1px rgba(15, 23, 42, 0.25));
        }

        @keyframes gpsCarPulse {
            0% {
                transform: scale(0.72);
                opacity: 0.65;
            }

            70% {
                transform: scale(1.28);
                opacity: 0;
            }

            100% {
                transform: scale(1.28);
                opacity: 0;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .gps-car-marker__wrapper {
                transition: none;
            }

            .gps-car-marker__pulse {
                animation: none;
            }
        }

    
        /* =====================================================
         * NAVEGAÇÃO RESPONSIVA FINAL
         *
         * Desktop acima de 900px:
         * - restaura o menu inferior original;
         * - oculta completamente o menu hambúrguer.
         *
         * Celular e tablet até 900px:
         * - oculta o menu inferior;
         * - mantém o menu hambúrguer no topo direito.
         * ===================================================== */
        @media (min-width: 901px) {
            .bottom-nav {
                position: fixed !important;
                bottom: max(18px, env(safe-area-inset-bottom)) !important;
                left: 50% !important;
                z-index: 1100 !important;
                display: grid !important;
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
                width: min(360px, calc(100vw - 30px)) !important;
                overflow: hidden !important;
                border: 1px solid rgba(255, 255, 255, 0.82) !important;
                border-radius: 22px !important;
                background: rgba(255, 255, 255, 0.96) !important;
                box-shadow: 0 18px 45px rgba(15, 23, 42, 0.16) !important;
                opacity: 1 !important;
                visibility: visible !important;
                transform: translateX(-50%) !important;
                backdrop-filter: blur(14px);
                -webkit-backdrop-filter: blur(14px);
            }

            .bottom-nav .nav-item {
                display: flex !important;
                min-height: 64px !important;
                flex-direction: column !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 5px !important;
                border: 0 !important;
                padding: 0 !important;
                background: transparent !important;
                color: #9aa3b2 !important;
                font-size: 0.7rem !important;
                cursor: pointer !important;
            }

            .bottom-nav .nav-item.active {
                color: #3a57e8 !important;
            }

            .bottom-nav .nav-item i {
                font-size: 0.9rem !important;
            }

            .mobile-menu-button,
            .mobile-menu-backdrop,
            .mobile-menu-drawer {
                display: none !important;
                visibility: hidden !important;
                opacity: 0 !important;
                pointer-events: none !important;
            }

            body.mobile-menu-open {
                overflow: hidden !important;
            }
        }

        @media (max-width: 900px) {
            .bottom-nav {
                display: none !important;
                visibility: hidden !important;
                opacity: 0 !important;
                pointer-events: none !important;
            }

            .mobile-menu-button {
                display: inline-flex !important;
                visibility: visible !important;
                opacity: 1 !important;
                pointer-events: auto !important;
            }

            .mobile-menu-backdrop {
                display: block !important;
            }

            .mobile-menu-drawer {
                display: flex !important;
            }
        }

        /* A modal sempre fica acima da navegação. */
        body.modal-open .bottom-nav,
        body.modal-open .mobile-menu-button,
        body.modal-open .mobile-menu-backdrop,
        body.modal-open .mobile-menu-drawer {
            visibility: hidden !important;
            opacity: 0 !important;
            pointer-events: none !important;
        }

    </style>
</head>
<body class="map-mode">

<div id="map"></div>

<!-- Menu compacto para celular e tablet -->
<button
    id="mobile-menu-btn"
    class="mobile-menu-button"
    type="button"
    aria-label="Abrir menu"
    aria-controls="mobile-menu-drawer"
    aria-expanded="false"
>
    <i class="fa-solid fa-bars"></i>
</button>

<div id="mobile-menu-backdrop" class="mobile-menu-backdrop" aria-hidden="true"></div>

<aside
    id="mobile-menu-drawer"
    class="mobile-menu-drawer"
    aria-hidden="true"
>
    <header class="mobile-menu-drawer__header">
        <div>
            <span class="mobile-menu-drawer__eyebrow">GPS Rota ANEXO</span>
            <strong class="mobile-menu-drawer__title">Menu</strong>
        </div>

        <button
            id="mobile-menu-close"
            class="mobile-menu-drawer__close"
            type="button"
            aria-label="Fechar menu"
        >
            <i class="fa-solid fa-xmark"></i>
        </button>
    </header>

    <nav class="mobile-menu-drawer__nav" aria-label="Navegação principal">
        <a class="mobile-menu-drawer__item is-active" href="/anexo/gpsemas/index.php">
            <span class="mobile-menu-drawer__icon">
                <i class="fa-solid fa-location-crosshairs"></i>
            </span>
            <span>
                <strong>Rastreio</strong>
                <small>Registrar uma nova rota</small>
            </span>
        </a>

        <a class="mobile-menu-drawer__item" href="/anexo/gpsemas/relatorios.php">
            <span class="mobile-menu-drawer__icon">
                <i class="fa-solid fa-map-location-dot"></i>
            </span>
            <span>
                <strong>Rotas salvas</strong>
                <small>Visualizar trajetos gravados</small>
            </span>
        </a>

        <a class="mobile-menu-drawer__item" href="/anexo/dist/dashboard.php">
            <span class="mobile-menu-drawer__icon">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </span>
            <span>
                <strong>Sair do GPS</strong>
                <small>Voltar ao painel do sistema</small>
            </span>
        </a>
    </nav>

    <footer class="mobile-menu-drawer__footer">
        <i class="fa-solid fa-shield-halved"></i>
        Sessão protegida
    </footer>
</aside>


<div
    id="gps-permission-overlay"
    class="glass-panel"
    style="position:fixed;top:50%;left:50%;z-index:2000;display:none;width:min(400px,calc(100vw - 28px));padding:22px;text-align:center;transform:translate(-50%,-50%);"
>
    <div style="margin-bottom:14px;color:#3a57e8;font-size:2.5rem;">
        <i class="fa-solid fa-location-dot"></i>
    </div>
    <h2 style="margin:0 0 8px;">Rastreamento GPS</h2>
    <p style="margin:0 0 18px;color:#6b7280;font-size:.86rem;line-height:1.5;">
        Autorize a localização e mantenha o GPS ativo durante a rota.
    </p>
    <button id="btn-enable-gps" class="btn btn-primary" style="width:100%;">
        <i class="fa-solid fa-location-crosshairs"></i>
        Ativar GPS
    </button>
</div>

<section id="tracker-view" class="view-section active">
    <div class="ui-overlay">
        <div id="main-controls-panel" class="glass-panel">
            <div class="header">
                <div style="display:flex;align-items:center;gap:9px;">
                    <div class="status-dot" id="gps-status"></div>
                    <h1>GPS</h1>
                </div>
                <span id="gps-accuracy" style="color:#888;font-size:.7rem;font-weight:600;">-- m</span>
            </div>

            <div class="stats-grid">
                <div class="stat-item">
                    <i class="fa-solid fa-road"></i>
                    <div class="stat-content">
                        <span class="label">Distância</span>
                        <span class="value" id="distance">0.00 km</span>
                    </div>
                </div>
                <div class="stat-item">
                    <i class="fa-regular fa-clock"></i>
                    <div class="stat-content">
                        <span class="label">Tempo</span>
                        <span class="value" id="time">00:00:00</span>
                    </div>
                </div>
            </div>

            <div class="gps-pwa-panel">
                <div class="gps-pwa-status"><span id="pwa-network">Verificando conexão</span><span id="pwa-queue">Verificando rota</span><span id="pwa-wake" hidden>Tela ativa</span></div>
                <div id="pwa-note" class="gps-pwa-note" role="status"></div>
                <div class="gps-pwa-actions"><button id="pwa-install" type="button" hidden>Instalar aplicativo</button><button id="pwa-sync" type="button" hidden>Sincronizar agora</button></div>
            </div>
            <div class="controls">
                <button id="start-btn" class="btn btn-primary" disabled>
                    <i class="fa-solid fa-play"></i>
                    Iniciar
                </button>
                <button id="stop-btn" class="btn btn-danger" disabled>
                    <i class="fa-solid fa-stop"></i>
                    Finalizar
                </button>
            </div>

            <div id="route-destination" class="route-destination" aria-live="polite">
                <div class="route-destination__header">
                    <div class="route-destination__heading">
                        <span class="route-destination__icon">
                            <i class="fa-solid fa-location-dot"></i>
                        </span>
                        <div style="min-width:0;">
                            <span class="route-destination__label">Destino selecionado</span>
                            <strong id="route-destination-name" class="route-destination__name">—</strong>
                        </div>
                    </div>

                    <div class="route-destination__actions">
                        <button
                            id="route-destination-toggle"
                            type="button"
                            class="route-destination__toggle"
                            aria-expanded="false"
                            aria-controls="route-destination-body"
                        >
                            <i class="fa-solid fa-chevron-up"></i>
                            <span>Detalhes</span>
                        </button>

                        <button
                            id="change-request-btn"
                            type="button"
                            class="route-destination__change"
                        >
                            <i class="fa-solid fa-rotate"></i>
                            Trocar
                        </button>
                    </div>
                </div>

                <div id="route-destination-body" class="route-destination__body">
                    <div class="route-destination__row">
                        <span>CPF</span>
                        <strong id="route-destination-cpf">—</strong>
                    </div>
                    <div class="route-destination__row">
                        <span>Ajuda</span>
                        <strong id="route-destination-help">—</strong>
                    </div>
                    <div class="route-destination__row">
                        <span>Solicitação</span>
                        <strong id="route-destination-request">—</strong>
                    </div>
                    <div class="route-destination__row">
                        <span>Status</span>
                        <strong id="route-destination-status">—</strong>
                    </div>
                    <div class="route-destination__row">
                        <span>Endereço</span>
                        <strong id="route-destination-address">—</strong>
                    </div>
                </div>
            </div>

            <div id="log-message" class="log-message">Aguardando GPS...</div>
        </div>
    </div>
</section>

<nav class="bottom-nav" aria-label="Navegação principal">
    <button
        type="button"
        class="nav-item active"
        onclick="window.location.href='/anexo/gpsemas/index.php'"
    >
        <i class="fa-solid fa-location-crosshairs"></i>
        <span>Rastreio</span>
    </button>

    <button
        type="button"
        class="nav-item"
        onclick="window.location.href='/anexo/gpsemas/relatorios.php'"
    >
        <i class="fa-solid fa-list-check"></i>
        <span>Relatórios</span>
    </button>

    <button
        type="button"
        class="nav-item"
        onclick="window.location.href='/anexo/dist/dashboard.php'"
    >
        <i class="fa-solid fa-reply"></i>
        <span>Sair</span>
    </button>
</nav>

<div id="request-modal" class="request-modal" aria-hidden="true">
    <div
        class="request-modal__dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="request-modal-title"
    >
        <header class="request-modal__header">
            <div>
                <h2 id="request-modal-title" class="request-modal__title">
                    Selecionar solicitação da rota
                </h2>
                <p class="request-modal__subtitle">
                    Localize o solicitante, revise os dados e confirme o destino.
                </p>
            </div>

            <button
                id="request-modal-close"
                type="button"
                class="request-modal__close"
                aria-label="Fechar"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>
        </header>

        <div class="request-modal__body">
            <section class="request-modal__list-pane">
                <div class="request-search">
                    <div class="request-search__field">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input
                            id="request-search-input"
                            class="request-search__input"
                            type="search"
                            inputmode="search"
                            maxlength="100"
                            autocomplete="off"
                            placeholder="Nome, CPF, telefone ou solicitação"
                        >
                        <button
                            id="request-search-clear"
                            type="button"
                            class="request-search__clear"
                            aria-label="Limpar pesquisa"
                        >
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                    <p class="request-search__hint">
                        Toque em uma solicitação para visualizar todos os detalhes.
                    </p>
                </div>

                <div id="request-results" class="request-results" aria-live="polite">
                    <div class="request-state">
                        <div class="request-state__content">
                            <div class="request-state__icon">
                                <i class="fa-solid fa-spinner fa-spin"></i>
                            </div>
                            <p class="request-state__title">Carregando solicitações</p>
                            <p class="request-state__text">Aguarde um instante.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="request-modal__detail-pane">
                <div class="request-detail-mobile-header">
                    <button
                        id="request-detail-back"
                        type="button"
                        class="request-detail-mobile-back"
                    >
                        <i class="fa-solid fa-arrow-left"></i>
                        Voltar à lista
                    </button>
                </div>

                <div id="request-details" class="request-details">
                    <div class="request-state" style="min-height:100%;">
                        <div class="request-state__content">
                            <div class="request-state__icon">
                                <i class="fa-regular fa-address-card"></i>
                            </div>
                            <p class="request-state__title">Selecione uma solicitação</p>
                            <p class="request-state__text">
                                Os dados completos aparecerão nesta área.
                            </p>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <footer class="request-modal__footer">
            <button
                id="request-cancel-btn"
                type="button"
                class="request-modal__button request-modal__button--secondary"
            >
                Cancelar
            </button>
            <button
                id="request-confirm-btn"
                type="button"
                class="request-modal__button request-modal__button--primary"
                disabled
            >
                <i class="fa-solid fa-route"></i>
                Confirmar e iniciar
            </button>
        </footer>
    </div>
</div>

<div id="request-toast" class="request-toast" role="status" aria-live="polite"></div>

<script>
    window.GPS_PWA_OWNER = <?= json_encode(hash('sha256', (string) $_SESSION['user_id'] . ':' . $cpfResponsavel)) ?>;
    window.USER_CPF = <?= json_encode($cpfResponsavel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    window.USER_NOME = <?= json_encode($nomeResponsavel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    window.GPS_ROTA_CSRF = <?= json_encode($gpsRotaCsrf, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    window.ROTA_SOLICITACAO = <?= json_encode($initialSelection, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    window.ROTA_SOLICITACAO_ID = window.ROTA_SOLICITACAO
        ? Number(window.ROTA_SOLICITACAO.solicitacao_id || 0)
        : null;
    window.ROTA_SOLICITANTE_ID = window.ROTA_SOLICITACAO
        ? Number(window.ROTA_SOLICITACAO.solicitante_id || 0)
        : null;
    window.ROTA_SOLICITANTE_CPF = window.ROTA_SOLICITACAO
        ? String(window.ROTA_SOLICITACAO.cpf || '')
        : null;
    window.ROTA_AJUDA_TIPO_ID = window.ROTA_SOLICITACAO
        ? Number(window.ROTA_SOLICITACAO.ajuda_tipo_id || 0) || null
        : null;
    window.ROTA_AJUDA_TIPO_NOME = window.ROTA_SOLICITACAO
        ? String(window.ROTA_SOLICITACAO.ajuda_tipo_nome || '')
        : null;
</script>

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""
></script>

<script src="/anexo/gpsemas/pwa-store.js"></script>
<script src="/anexo/gpsemas/pwa-ui.js"></script>
<script src="/anexo/gpsemas/script.js?v=<?= htmlspecialchars($scriptVersion, ENT_QUOTES, 'UTF-8') ?>"></script>

<script>
(function () {
    'use strict';

    var API_URL = '/anexo/gpsemas/buscar_solicitacoes.php';
    var SELECT_URL = '/anexo/gpsemas/selecionar_solicitacao_rota.php';

    var startButton = document.getElementById('start-btn');
    var modal = document.getElementById('request-modal');
    var closeButton = document.getElementById('request-modal-close');
    var cancelButton = document.getElementById('request-cancel-btn');
    var confirmButton = document.getElementById('request-confirm-btn');
    var changeButton = document.getElementById('change-request-btn');
    var mobileBackButton = document.getElementById('request-detail-back');
    var searchInput = document.getElementById('request-search-input');
    var clearButton = document.getElementById('request-search-clear');
    var results = document.getElementById('request-results');
    var details = document.getElementById('request-details');
    var toast = document.getElementById('request-toast');

    var destination = document.getElementById('route-destination');
    var destinationName = document.getElementById('route-destination-name');
    var destinationCpf = document.getElementById('route-destination-cpf');
    var destinationHelp = document.getElementById('route-destination-help');
    var destinationRequest = document.getElementById('route-destination-request');
    var destinationStatus = document.getElementById('route-destination-status');
    var destinationAddress = document.getElementById('route-destination-address');

    var selectedRequest = window.ROTA_SOLICITACAO || null;
    var displayedRequests = [];
    var controller = null;
    var searchTimer = null;
    var toastTimer = null;

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    }

    function normalize(value, fallback) {
        var text = String(value == null ? '' : value).trim();
        return text !== '' ? text : (fallback || 'Não informado');
    }

    function onlyDigits(value) {
        return String(value == null ? '' : value).replace(/\D+/g, '');
    }

    function formatCpf(value) {
        var digits = onlyDigits(value).slice(0, 11);

        if (digits.length !== 11) {
            return normalize(value);
        }

        return digits.replace(
            /(\d{3})(\d{3})(\d{3})(\d{2})/,
            '$1.$2.$3-$4'
        );
    }

    function formatPhone(value) {
        var digits = onlyDigits(value);

        if (digits.length === 11) {
            return digits.replace(
                /(\d{2})(\d{5})(\d{4})/,
                '($1) $2-$3'
            );
        }

        if (digits.length === 10) {
            return digits.replace(
                /(\d{2})(\d{4})(\d{4})/,
                '($1) $2-$3'
            );
        }

        return normalize(value);
    }

    function formatMoney(value) {
        var number = Number(value);

        if (!isFinite(number)) {
            return 'Não informado';
        }

        return number.toLocaleString('pt-BR', {
            style: 'currency',
            currency: 'BRL'
        });
    }

    function initials(name) {
        var parts = String(name || '')
            .trim()
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2);

        if (!parts.length) {
            return 'S';
        }

        return parts.map(function (part) {
            return part.charAt(0).toUpperCase();
        }).join('');
    }

    function safePhotoUrl(path) {
        var value = String(path || '').trim().replace(/\\/g, '/');

        if (!value || /^(javascript|data|vbscript):/i.test(value)) {
            return '';
        }

        if (
            /^https?:\/\//i.test(value)
            || value.indexOf('/') === 0
            || value.indexOf('../') === 0
        ) {
            return value;
        }

        if (value.indexOf('./') === 0) {
            value = value.substring(2);
        }

        return '/anexo/dist/' + value.replace(/^\/+/, '');
    }

    function statusClass(status) {
        var value = String(status || '').toLowerCase();

        if (value.indexOf('aberto') !== -1 || value.indexOf('andamento') !== -1) {
            return 'status-badge--open';
        }

        if (value.indexOf('pend') !== -1) {
            return 'status-badge--pending';
        }

        if (value.indexOf('concl') !== -1 || value.indexOf('final') !== -1) {
            return 'status-badge--done';
        }

        if (value.indexOf('cancel') !== -1) {
            return 'status-badge--cancelled';
        }

        return 'status-badge--neutral';
    }

    function requestAddress(request) {
        if (request && request.endereco_destino) {
            return normalize(request.endereco_destino, 'Endereço não informado');
        }

        var parts = [];
        var street = normalize(request && request.endereco, '');
        var number = normalize(request && request.numero, '');
        var neighborhood = normalize(request && request.bairro_nome, '');
        var complement = normalize(request && request.complemento, '');
        var reference = normalize(request && request.referencia, '');

        if (street) {
            parts.push(number ? street + ', ' + number : street);
        }

        if (neighborhood) {
            parts.push(neighborhood);
        }

        if (complement) {
            parts.push(complement);
        }

        if (reference) {
            parts.push('Ref.: ' + reference);
        }

        return parts.join(' - ') || 'Endereço não informado';
    }

    function benefitName(request) {
        if (request && String(request.ajuda_tipo_nome || '').trim() !== '') {
            return String(request.ajuda_tipo_nome).trim();
        }

        if (request && Number(request.ajuda_tipo_id || 0) > 0) {
            return 'Tipo de ajuda #' + Number(request.ajuda_tipo_id);
        }

        return 'Não informado';
    }

    function showToast(message) {
        window.clearTimeout(toastTimer);
        toast.textContent = message;
        toast.classList.add('is-visible');

        toastTimer = window.setTimeout(function () {
            toast.classList.remove('is-visible');
        }, 3800);
    }

    function avatarHtml(request, large) {
        var photo = safePhotoUrl(request.foto_path);
        var extraClass = large ? ' request-avatar--large' : '';

        if (photo) {
            return '<div class="request-avatar' + extraClass + '">'
                + '<img src="' + escapeHtml(photo) + '" alt="Foto de '
                + escapeHtml(request.nome)
                + '" loading="lazy" onerror="this.parentElement.textContent=\''
                + escapeHtml(initials(request.nome))
                + '\'">'
                + '</div>';
        }

        return '<div class="request-avatar' + extraClass + '">'
            + escapeHtml(initials(request.nome))
            + '</div>';
    }

    function renderState(icon, title, text) {
        return '<div class="request-state">'
            + '<div class="request-state__content">'
            + '<div class="request-state__icon"><i class="' + icon + '"></i></div>'
            + '<p class="request-state__title">' + escapeHtml(title) + '</p>'
            + '<p class="request-state__text">' + escapeHtml(text) + '</p>'
            + '</div></div>';
    }

    function renderLoading() {
        results.innerHTML = renderState(
            'fa-solid fa-spinner fa-spin',
            'Consultando solicitações',
            'Aguarde um instante.'
        );
    }

    function renderResults() {
        if (!displayedRequests.length) {
            results.innerHTML = renderState(
                'fa-solid fa-magnifying-glass',
                'Nenhuma solicitação encontrada',
                'Revise o nome, CPF, telefone ou número pesquisado.'
            );
            return;
        }

        var html = '<div class="request-results__summary">'
            + displayedRequests.length
            + (displayedRequests.length === 1
                ? ' solicitação encontrada'
                : ' solicitações encontradas')
            + '</div>';

        displayedRequests.forEach(function (request) {
            var isSelected = selectedRequest
                && Number(selectedRequest.solicitacao_id)
                    === Number(request.solicitacao_id);

            html += '<button type="button" class="request-card'
                + (isSelected ? ' is-selected' : '')
                + '" data-request-id="' + Number(request.solicitacao_id) + '">';

            html += '<div class="request-card__head">'
                + avatarHtml(request, false)
                + '<div class="request-card__main">'
                + '<span class="request-card__name">' + escapeHtml(request.nome) + '</span>'
                + '<span class="request-card__identification">'
                + 'CPF: ' + escapeHtml(formatCpf(request.cpf)) + '<br>'
                + 'Solicitação #' + Number(request.solicitacao_id)
                + '</span></div>'
                + '<span class="status-badge ' + statusClass(request.status) + '">'
                + escapeHtml(normalize(request.status, 'Sem status'))
                + '</span></div>';

            html += '<div class="request-card__meta">'
                + '<span class="request-card__address">'
                + '<i class="fa-solid fa-location-dot"></i> '
                + escapeHtml(requestAddress(request))
                + '</span>'
                + '<span>' + escapeHtml(normalize(
                    request.data_solicitacao_formatada,
                    'Sem data'
                )) + '</span>'
                + '</div></button>';
        });

        results.innerHTML = html;

        Array.prototype.forEach.call(
            results.querySelectorAll('[data-request-id]'),
            function (card) {
                card.addEventListener('click', function () {
                    var id = Number(card.getAttribute('data-request-id'));

                    selectedRequest = displayedRequests.find(function (item) {
                        return Number(item.solicitacao_id) === id;
                    }) || null;

                    if (!selectedRequest) {
                        return;
                    }

                    confirmButton.disabled = false;
                    renderResults();
                    renderDetails(selectedRequest);

                    if (window.matchMedia('(max-width: 760px)').matches) {
                        modal.classList.add('is-detail-step');
                    }
                });
            }
        );
    }

    function detailItem(label, value, full) {
        return '<div class="request-detail-item'
            + (full ? ' request-detail-item--full' : '')
            + '"><span class="request-detail-item__label">'
            + escapeHtml(label)
            + '</span><span class="request-detail-item__value">'
            + escapeHtml(normalize(value))
            + '</span></div>';
    }

    function renderDetails(request) {
        var socialBenefits = [
            String(request.bpc || '').toLowerCase() === 'sim' ? 'BPC' : '',
            String(request.pbf || '').toLowerCase() === 'sim' ? 'PBF' : '',
            String(request.beneficio_municipal || '').toLowerCase() === 'sim'
                ? 'Benefício municipal'
                : '',
            String(request.beneficio_estadual || '').toLowerCase() === 'sim'
                ? 'Benefício estadual'
                : '',
            String(request.beneficio_semas || '').toLowerCase() === 'sim'
                ? 'Benefício ANEXO'
                : ''
        ].filter(Boolean).join(', ') || 'Nenhum informado';

        var complement = [
            request.complemento,
            request.referencia ? 'Ref.: ' + request.referencia : ''
        ].filter(function (value) {
            return String(value || '').trim() !== '';
        }).join(' | ');

        details.innerHTML =
            '<div class="request-profile">'
            + avatarHtml(request, true)
            + '<div class="request-profile__identity">'
            + '<h3 class="request-profile__name">' + escapeHtml(request.nome) + '</h3>'
            + '<p class="request-profile__cpf">CPF: '
            + escapeHtml(formatCpf(request.cpf))
            + (request.nis ? ' • NIS: ' + escapeHtml(request.nis) : '')
            + '</p>'
            + '<span class="status-badge ' + statusClass(request.status) + '">'
            + escapeHtml(normalize(request.status, 'Sem status'))
            + '</span></div></div>'

            + '<section class="request-section">'
            + '<h4 class="request-section__title">'
            + '<i class="fa-solid fa-file-lines"></i> Solicitação</h4>'
            + '<div class="request-detail-grid">'
            + detailItem('Número', '#' + request.solicitacao_id)
            + detailItem('Data', request.data_solicitacao_formatada)
            + detailItem('Tipo de ajuda', benefitName(request), true)
            + detailItem('Origem', request.origem)
            + detailItem('Resumo do atendimento', request.resumo_solicitacao, true)
            + '</div></section>'

            + '<section class="request-section">'
            + '<h4 class="request-section__title">'
            + '<i class="fa-solid fa-user"></i> Dados pessoais</h4>'
            + '<div class="request-detail-grid">'
            + detailItem('Telefone', formatPhone(request.telefone))
            + detailItem('Nascimento', request.data_nascimento_formatada)
            + detailItem('Gênero', request.genero)
            + detailItem('Trabalho', request.trabalho)
            + detailItem('PCD', request.pcd)
            + detailItem('Moradores', request.total_moradores)
            + '</div></section>'

            + '<section class="request-section">'
            + '<h4 class="request-section__title">'
            + '<i class="fa-solid fa-house"></i> Endereço</h4>'
            + '<div class="request-detail-grid">'
            + detailItem('Endereço completo', requestAddress(request), true)
            + detailItem('Complemento / referência', complement, true)
            + '</div></section>'

            + '<section class="request-section">'
            + '<h4 class="request-section__title">'
            + '<i class="fa-solid fa-hand-holding-heart"></i> Situação social</h4>'
            + '<div class="request-detail-grid">'
            + detailItem(
                'Renda familiar',
                request.renda_familiar !== null
                    && request.renda_familiar !== ''
                    ? formatMoney(request.renda_familiar)
                    : null
            )
            + detailItem('Benefícios', socialBenefits)
            + detailItem('Resumo do caso', request.resumo_solicitante, true)
            + '</div></section>';

        window.requestAnimationFrame(function () {
            details.scrollTop = 0;
        });
    }

    async function loadRequests(query) {
        if (controller) {
            controller.abort();
        }

        controller = new AbortController();
        renderLoading();

        try {
            var url = new URL(API_URL, window.location.origin);
            url.searchParams.set('q', String(query || '').trim());

            var response = await fetch(url.toString(), {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: controller.signal
            });

            var text = await response.text();
            var payload = null;

            try {
                payload = JSON.parse(text);
            } catch (parseError) {
                throw new Error(
                    'O servidor retornou uma resposta inválida ao consultar as solicitações.'
                );
            }

            if (!response.ok || !payload || payload.ok !== true) {
                throw new Error(
                    payload && payload.message
                        ? payload.message
                        : 'Não foi possível consultar as solicitações.'
                );
            }

            displayedRequests = Array.isArray(payload.data)
                ? payload.data
                : [];

            renderResults();
        } catch (error) {
            if (error && error.name === 'AbortError') {
                return;
            }

            displayedRequests = [];
            results.innerHTML = renderState(
                'fa-solid fa-triangle-exclamation',
                'Falha na consulta',
                error && error.message
                    ? error.message
                    : 'Não foi possível consultar as solicitações.'
            );
        }
    }

    function updateDestination(request) {
        if (!request) {
            destination.classList.remove('is-visible');
            return;
        }

        destinationName.textContent = normalize(request.nome, 'Solicitante');
        destinationCpf.textContent = formatCpf(request.cpf);
        destinationHelp.textContent = benefitName(request);
        destinationRequest.textContent = '#' + Number(request.solicitacao_id || 0);
        destinationStatus.textContent = normalize(request.status, 'Sem status');
        destinationAddress.textContent = requestAddress(request);
        destination.classList.add('is-visible');
    }

    function openModal() {
        if (window.GPS_ROUTE_BUSY) { showToast('Finalize ou sincronize a rota atual primeiro.'); return; }
        if (!navigator.onLine) { showToast('Conecte-se para selecionar uma nova solicitação.'); return; }
        modal.classList.add('is-open');
        modal.classList.remove('is-detail-step');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');

        confirmButton.disabled = !selectedRequest;

        if (selectedRequest) {
            renderDetails(selectedRequest);
        } else {
            details.innerHTML = renderState(
                'fa-regular fa-address-card',
                'Selecione uma solicitação',
                'Os dados completos aparecerão nesta área.'
            );
        }

        loadRequests(searchInput.value);

        window.setTimeout(function () {
            searchInput.focus();
        }, 80);
    }

    function closeModal() {
        modal.classList.remove('is-open');
        modal.classList.remove('is-detail-step');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
    }

    async function confirmSelection() {
        if (!selectedRequest) {
            showToast('Selecione uma solicitação.');
            return;
        }

        var originalHtml = confirmButton.innerHTML;
        confirmButton.disabled = true;
        confirmButton.innerHTML =
            '<i class="fa-solid fa-spinner fa-spin"></i> Preparando rota';

        try {
            var response = await fetch(SELECT_URL, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': window.GPS_ROTA_CSRF
                },
                body: JSON.stringify({
                    solicitacao_id: Number(selectedRequest.solicitacao_id),
                    csrf_token: window.GPS_ROTA_CSRF
                })
            });

            var text = await response.text();
            var payload = null;

            try {
                payload = JSON.parse(text);
            } catch (parseError) {
                console.error(
                    '[GPS ANEXO] Resposta inválida de selecionar_solicitacao_rota.php:',
                    response.status,
                    text
                );

                throw new Error(
                    'Não foi possível interpretar a resposta da seleção. HTTP '
                    + response.status
                    + '.'
                );
            }

            if (!response.ok || !payload || payload.ok !== true) {
                throw new Error(
                    payload && payload.message
                        ? payload.message
                        : 'Não foi possível vincular a solicitação.'
                );
            }

            selectedRequest = Object.assign(
                {},
                selectedRequest,
                payload.data || {}
            );

            window.ROTA_SOLICITACAO = Object.assign({}, selectedRequest);
            window.ROTA_SOLICITACAO_ID = Number(selectedRequest.solicitacao_id);
            window.ROTA_SOLICITANTE_ID = Number(selectedRequest.solicitante_id);
            window.ROTA_SOLICITANTE_CPF = selectedRequest.cpf || null;
            window.ROTA_AJUDA_TIPO_ID = Number(selectedRequest.ajuda_tipo_id || 0) || null;
            window.ROTA_AJUDA_TIPO_NOME = benefitName(selectedRequest);

            sessionStorage.setItem(
                'gps_rota_solicitacao',
                JSON.stringify(window.ROTA_SOLICITACAO)
            );

            updateDestination(selectedRequest);

            document.dispatchEvent(
                new CustomEvent('rota:solicitacao-selecionada', {
                    detail: Object.assign({}, selectedRequest)
                })
            );

            closeModal();

            if (startButton && !startButton.disabled) {
                startButton.click();
            } else {
                showToast(
                    'Destino confirmado. Aguarde o GPS liberar o botão Iniciar.'
                );
            }
        } catch (error) {
            showToast(
                error && error.message
                    ? error.message
                    : 'Não foi possível preparar a rota.'
            );
        } finally {
            confirmButton.innerHTML = originalHtml;
            confirmButton.disabled = !selectedRequest;
        }
    }

    startButton.addEventListener('click', function (event) {
        if (window.ROTA_SOLICITACAO_ID || window.GPS_ROUTE_BUSY) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
        openModal();
    }, true);

    changeButton.addEventListener('click', openModal);
    closeButton.addEventListener('click', closeModal);
    cancelButton.addEventListener('click', closeModal);
    confirmButton.addEventListener('click', confirmSelection);

    mobileBackButton.addEventListener('click', function () {
        modal.classList.remove('is-detail-step');
    });

    searchInput.addEventListener('input', function () {
        var query = searchInput.value.trim();

        clearButton.classList.toggle('is-visible', query.length > 0);
        window.clearTimeout(searchTimer);

        searchTimer = window.setTimeout(function () {
            loadRequests(query);
        }, 320);
    });

    clearButton.addEventListener('click', function () {
        searchInput.value = '';
        clearButton.classList.remove('is-visible');
        searchInput.focus();
        loadRequests('');
    });

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            if (
                modal.classList.contains('is-detail-step')
                && window.matchMedia('(max-width: 760px)').matches
            ) {
                modal.classList.remove('is-detail-step');
                return;
            }

            closeModal();
        }
    });


    document.addEventListener('rota:nova-rota', function () {
        selectedRequest = null;
        displayedRequests = [];

        confirmButton.disabled = true;
        searchInput.value = '';
        clearButton.classList.remove('is-visible');

        modal.classList.remove('is-detail-step');

        details.innerHTML = renderState(
            'fa-regular fa-address-card',
            'Selecione uma solicitação',
            'Os dados completos aparecerão nesta área.'
        );

        updateDestination(null);
    });

    updateDestination(selectedRequest);
})();
</script>

<script>
(function () {
    'use strict';

    var menuButton = document.getElementById('mobile-menu-btn');
    var menuBackdrop = document.getElementById('mobile-menu-backdrop');
    var menuDrawer = document.getElementById('mobile-menu-drawer');
    var menuClose = document.getElementById('mobile-menu-close');

    var destination = document.getElementById('route-destination');
    var destinationToggle = document.getElementById('route-destination-toggle');

    function openMobileMenu() {
        if (!menuButton || !menuBackdrop || !menuDrawer) {
            return;
        }

        menuButton.setAttribute('aria-expanded', 'true');
        menuBackdrop.classList.add('is-open');
        menuDrawer.classList.add('is-open');
        menuBackdrop.setAttribute('aria-hidden', 'false');
        menuDrawer.setAttribute('aria-hidden', 'false');
        document.body.classList.add('mobile-menu-open');

        window.setTimeout(function () {
            if (menuClose) {
                menuClose.focus();
            }
        }, 50);
    }

    function closeMobileMenu() {
        if (!menuButton || !menuBackdrop || !menuDrawer) {
            return;
        }

        menuButton.setAttribute('aria-expanded', 'false');
        menuBackdrop.classList.remove('is-open');
        menuDrawer.classList.remove('is-open');
        menuBackdrop.setAttribute('aria-hidden', 'true');
        menuDrawer.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('mobile-menu-open');
    }

    function setDestinationExpanded(expanded) {
        if (!destination || !destinationToggle) {
            return;
        }

        destination.classList.toggle('is-expanded', expanded);
        destinationToggle.setAttribute(
            'aria-expanded',
            expanded ? 'true' : 'false'
        );

        var icon = destinationToggle.querySelector('i');

        if (icon) {
            icon.className = expanded
                ? 'fa-solid fa-chevron-down'
                : 'fa-solid fa-chevron-up';
        }
    }

    if (menuButton) {
        menuButton.addEventListener('click', openMobileMenu);
    }

    if (menuBackdrop) {
        menuBackdrop.addEventListener('click', closeMobileMenu);
    }

    if (menuClose) {
        menuClose.addEventListener('click', closeMobileMenu);
    }

    if (menuDrawer) {
        Array.prototype.forEach.call(
            menuDrawer.querySelectorAll('a'),
            function (link) {
                link.addEventListener('click', closeMobileMenu);
            }
        );
    }

    if (destinationToggle) {
        destinationToggle.addEventListener('click', function () {
            setDestinationExpanded(
                !destination.classList.contains('is-expanded')
            );
        });
    }

    document.addEventListener(
        'rota:solicitacao-selecionada',
        function () {
            if (window.matchMedia('(max-width: 900px)').matches) {
                setDestinationExpanded(false);
            }
        }
    );

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }

        if (menuDrawer && menuDrawer.classList.contains('is-open')) {
            closeMobileMenu();
        }
    });

    window.addEventListener('resize', function () {
        if (!window.matchMedia('(max-width: 900px)').matches) {
            closeMobileMenu();
            setDestinationExpanded(false);
        }
    });

    setDestinationExpanded(false);
})();
</script>

</body>
</html>
