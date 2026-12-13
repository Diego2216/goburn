<?php
declare(strict_types=1);

// Access timestamps can contain seven fractional digits. Keep the last digit for ordering.
function accessTime(string $timestamp): string
{
    if (!preg_match('/^(\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d)(?:\.(\d{1,7}))?(Z|[+-]\d\d:\d\d)?$/D', $timestamp, $parts)) {
        throw new InvalidArgumentException('Data inválida');
    }
    $zone = ($parts[3] ?? '') ?: 'Z';
    if ($zone !== 'Z' && ((int)substr($zone,1,2)>23 || (int)substr($zone,4,2)>59)) throw new InvalidArgumentException('Data inválida');
    if (substr($parts[1],0,4)==='0000') throw new InvalidArgumentException('Data inválida');
    $date = new DateTimeImmutable($parts[1].$zone);
    $warnings = DateTimeImmutable::getLastErrors();
    if ($warnings && ($warnings['warning_count'] || $warnings['error_count'])) throw new InvalidArgumentException('Data inválida');
    $utc=$date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    if (strlen($utc)!==19 || substr($utc,0,4)==='0000') throw new InvalidArgumentException('Data inválida');
    return $utc.'.'.str_pad($parts[2] ?? '', 7, '0');
}

function applyEvent(array $event, string $product): ?string
{
    $kind = $event['Event'] ?? '';
    if (!in_array($kind, ['Product_Access_Started','Product_Access_Ended'], true)) return null;
    if (!isset($event['IsTest']) || !is_bool($event['IsTest'])) throw new InvalidArgumentException('IsTest inválido');
    if ($event['IsTest']) return null;
    $data = $event['Data'] ?? null;
    if (!is_array($data) || !is_array($data['Product'] ?? null) || !is_string($data['Product']['Id'] ?? null) || !is_string($data['AccessType'] ?? null)) {
        throw new InvalidArgumentException('Evento inválido');
    }
    if ($data['Product']['Id'] !== $product || strtolower($data['AccessType']) !== 'subscription') return null;
    if (!is_array($data['Member'] ?? null) || !is_string($data['Member']['Email'] ?? null) || !is_string($data['SubscriptionId'] ?? null)) {
        throw new InvalidArgumentException('Assinatura inválida');
    }
    $id = $data['SubscriptionId'];
    $email = strtolower(trim($data['Member']['Email']));
    if (!preg_match('/^[a-zA-Z0-9_-]{1,100}$/D', $id) || strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Assinatura inválida');
    }
    $active = $kind === 'Product_Access_Started';
    $timestamp = $data[$active ? 'AccessStartedAt' : 'AccessEndedAt'] ?? null;
    if (!is_string($timestamp)) throw new InvalidArgumentException('Data inválida');
    $at = accessTime($timestamp);
    $db = database();
    $db->beginTransaction();
    try {
        query('INSERT INTO entitlements (subscription_id,email,active,effective_at) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE subscription_id=VALUES(subscription_id)', [$id,$email,(int)$active,$at]);
        // Prefer removal when both events share an effective timestamp.
        query('UPDATE entitlements SET email=?,active=?,effective_at=? WHERE subscription_id=? AND (effective_at < ? OR (effective_at=? AND active > ?))', [$email,(int)$active,$at,$id,$at,$at,(int)$active]);
        $accepted=$active && (bool)query('SELECT 1 FROM entitlements WHERE subscription_id=? AND email=? AND active=1 AND effective_at=?',[$id,$email,$at])->fetchColumn();
        $db->commit();
        return $accepted?$email:null;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}
