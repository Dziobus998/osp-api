<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

$host = 'ep-soft-grass-algd730v.c-3.eu-central-1.aws.neon.tech';
$port = '5432';
$dbname = 'neondb';
$user = 'neondb_owner';
$password = 'npg_tmDZfMGwzS74'; // TWOJE HASŁO

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $sql = "
        SELECT 
            s.id as samochod_id,
            s.numer_boczny,
            s.nazwa as samochod_nazwa,
            s.model,
            g.id as gablota_id,
            g.nazwa as gablota_nazwa,
            sz.id as sprzet_id,
            sz.nazwa as sprzet_nazwa,
            sz.opis,
            sz.dane_techniczne
        FROM samochody s
        LEFT JOIN gabloty g ON g.samochod_id = s.id
        LEFT JOIN sprzet sz ON sz.gablota_id = g.id
        ORDER BY s.id, g.id, sz.id
    ";
    
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $result = [];
    foreach ($rows as $row) {
        $samochodId = $row['samochod_id'];
        $gablotaId = $row['gablota_id'];
        
        if (!isset($result[$samochodId])) {
            $result[$samochodId] = [
                'id' => $samochodId,
                'numer_boczny' => $row['numer_boczny'],
                'nazwa' => $row['samochod_nazwa'],
                'model' => $row['model'],
                'gabloty' => []
            ];
        }
        
        if ($gablotaId && !isset($result[$samochodId]['gabloty'][$gablotaId])) {
            $result[$samochodId]['gabloty'][$gablotaId] = [
                'id' => $gablotaId,
                'nazwa' => $row['gablota_nazwa'],
                'sprzet' => []
            ];
        }
        
        if ($row['sprzet_id']) {
            $result[$samochodId]['gabloty'][$gablotaId]['sprzet'][] = [
                'id' => $row['sprzet_id'],
                'nazwa' => $row['sprzet_nazwa'],
                'opis' => $row['opis'] ?: '',
                'dane_techniczne' => $row['dane_techniczne'] ?: ''
            ];
        }
    }
    
    foreach ($result as &$samochod) {
        $samochod['gabloty'] = array_values($samochod['gabloty']);
    }
    
    echo json_encode(array_values($result), JSON_UNESCAPED_UNICODE);
    
} catch(PDOException $e) {
    echo json_encode(['error' => 'Błąd bazy: ' . $e->getMessage()]);
}
?>
