<?php
declare(strict_types=1);
// Mapeamento legado: apenas nomes de tabelas, sem alterar colunas ou dados.
const TABELAS_SECOM = [
    'roles' => 'perfis',
    'users' => 'usuarios',
    'login_limits' => 'limites_login',
    'audit_events' => 'eventos_auditoria',
    'demands' => 'demandas',
    'demand_team' => 'equipes_demanda',
    'demand_events' => 'historico_demanda',
    'team_unavailability' => 'indisponibilidades_equipe',
    'demand_media' => 'midias_demanda',
    'media_reviews' => 'analises_midia',
    'demand_publications' => 'publicacoes_demanda',
    'demand_complements' => 'complementacoes_demanda',
];
function planoRenomearTabelas(array $existentes): array {
    $plano = [];
    foreach (TABELAS_SECOM as $antiga => $nova) {
        if (!array_key_exists($antiga, $existentes)) {
            if (isset($existentes[$nova]) && $existentes[$nova] !== 'BASE TABLE') {
                throw new DomainException("Objeto não é tabela: $nova");
            }
            continue;
        }
        if ($existentes[$antiga] !== 'BASE TABLE') {
            throw new DomainException("Objeto legado não é tabela: $antiga");
        }
        if (array_key_exists($nova, $existentes)) {
            throw new DomainException("Conflito: $antiga e $nova existem. Nenhum dado foi mesclado ou apagado.");
        }
        $plano[$antiga] = $nova;
    }
    return $plano;
}
function tabelasExistentes(PDO $db): array {
    return $db->query('SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_KEY_PAIR);
}
function renomearTabelasLegadas(PDO $db): int {
    $plano = planoRenomearTabelas(tabelasExistentes($db));
    if (!$plano) return 0;
    $partes = [];
    foreach ($plano as $antiga => $nova) $partes[] = "`$antiga` TO `$nova`";
    // Identificadores provêm exclusivamente da constante. Um único RENAME preserva dados e FKs InnoDB.
    $db->exec('RENAME TABLE '.implode(', ', $partes));
    return count($plano);
}
