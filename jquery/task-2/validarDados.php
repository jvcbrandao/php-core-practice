<?php
header('Content-Type: application/json; charset=utf-8');

function onlyDigits($v) {
  return preg_replace('/\D/', '', (string)$v);
}

function isAllSame($s) {
  return $s !== '' && count(array_unique(str_split($s))) === 1;
}

function validarCPF($cpf) {
  if (strlen($cpf) !== 11) return false;
  if (isAllSame($cpf)) return false;

  $soma = 0;
  for ($i = 0; $i < 9; $i++) $soma += intval($cpf[$i]) * (10 - $i);
  $dv1 = ($soma * 10) % 11;
  if ($dv1 === 10) $dv1 = 0;
  if ($dv1 !== intval($cpf[9])) return false;

  $soma = 0;
  for ($i = 0; $i < 10; $i++) $soma += intval($cpf[$i]) * (11 - $i);
  $dv2 = ($soma * 10) % 11;
  if ($dv2 === 10) $dv2 = 0;

  return $dv2 === intval($cpf[10]);
}

function validarCNPJ($cnpj) {
  if (strlen($cnpj) !== 14) return false;
  if (isAllSame($cnpj)) return false;

  $calcDV = function($base) {
    $soma = 0;
    $peso = 2;
    for ($i = strlen($base) - 1; $i >= 0; $i--) {
      $soma += intval($base[$i]) * $peso;
      $peso = ($peso === 9) ? 2 : ($peso + 1);
    }
    $dv = 11 - ($soma % 11);
    return ($dv > 9) ? 0 : $dv;
  };

  $base12 = substr($cnpj, 0, 12);
  $dv1 = $calcDV($base12);
  $dv2 = $calcDV($base12 . $dv1);

  return $cnpj === ($base12 . $dv1 . $dv2);
}

// --------- lÃª entrada (GET ou POST) ----------
$jsonBody = [];
$rawBody = file_get_contents('php://input');

if ($rawBody !== false && trim($rawBody) !== '') {
  $decoded = json_decode($rawBody, true);
  if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
    $jsonBody = $decoded;
  }
}

$valor = $jsonBody['valor'] ?? $_POST['valor'] ?? $_GET['valor'] ?? '';
$tipo  = strtolower($jsonBody['tipo'] ?? $_POST['tipo'] ?? $_GET['tipo'] ?? '');

$doc = onlyDigits($valor);

$ok = false;
if ($tipo === 'cpf') {
  $ok = validarCPF($doc);
} elseif ($tipo === 'cnpj') {
  $ok = validarCNPJ($doc);
} else {
  $ok = false;
}

echo json_encode($ok);


