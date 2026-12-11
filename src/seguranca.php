<?php

declare(strict_types=1);

/**
 * Proteções passivas compartilhadas: sessão segura, CSRF e limite de login.
 *
 * Sem dependências novas e sem manutenção recorrente: basta incluir este
 * arquivo e chamar vm_iniciar_sessao() no lugar de session_start().
 */

function vm_requisicao_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    $proto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));

    return $proto === 'https';
}

function vm_iniciar_sessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    session_start([
        'cookie_lifetime' => 0,
        'cookie_path' => '/',
        // Secure só sob HTTPS para não quebrar o ambiente local em HTTP.
        'cookie_secure' => vm_requisicao_https(),
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

function vm_csrf_token(): string
{
    vm_iniciar_sessao();

    $token = $_SESSION['virtual_motors_csrf_token'] ?? null;
    if (!is_string($token) || $token === '') {
        $token = bin2hex(random_bytes(32));
        $_SESSION['virtual_motors_csrf_token'] = $token;
    }

    return $token;
}

function vm_csrf_campo(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(vm_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function vm_csrf_valido(): bool
{
    $enviado = $_POST['csrf_token'] ?? '';

    return is_string($enviado) && $enviado !== ''
        && hash_equals(vm_csrf_token(), $enviado);
}

/*
 * Limite de tentativas de login: 5 falhas em 15 minutos por e-mail + IP
 * bloqueiam novas tentativas até a janela expirar. O registro fica em
 * arquivo temporário do servidor (sem tabela nova); se o arquivo não puder
 * ser usado, cai para um contador na sessão. Limpar cookies não zera o
 * limite quando o arquivo funciona.
 */

function vm_login_chave(string $email): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'sem-ip');

    return hash('sha256', strtolower(trim($email)) . '|' . $ip);
}

function vm_login_arquivo(): string
{
    return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR . 'virtual-motors-login-tentativas.json';
}

/**
 * @return array<string, list<int>>
 */
function vm_login_ler_registros($handle): array
{
    rewind($handle);
    $conteudo = stream_get_contents($handle);
    $dados = is_string($conteudo) && $conteudo !== '' ? json_decode($conteudo, true) : null;

    return is_array($dados) ? $dados : [];
}

/**
 * @param callable(array<string, list<int>>): array{0: array<string, list<int>>, 1: mixed} $operacao
 */
function vm_login_com_registros(callable $operacao)
{
    $handle = @fopen(vm_login_arquivo(), 'c+');
    if ($handle === false) {
        return null;
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            return null;
        }
        [$registros, $resultado] = $operacao(vm_login_ler_registros($handle));
        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, (string) json_encode($registros));
        fflush($handle);
        flock($handle, LOCK_UN);

        return $resultado;
    } finally {
        fclose($handle);
    }
}

/**
 * @param list<int> $falhas
 * @return list<int>
 */
function vm_login_falhas_recentes(array $falhas, int $agora): array
{
    return array_values(array_filter(
        $falhas,
        static fn ($instante): bool => is_int($instante) && $instante > $agora - 900
    ));
}

/** Segundos restantes de bloqueio, ou 0 se a tentativa é permitida. */
function vm_login_bloqueio_segundos(string $email): int
{
    $agora = time();
    $chave = vm_login_chave($email);

    $bloqueio = vm_login_com_registros(
        static function (array $registros) use ($chave, $agora): array {
            $falhas = vm_login_falhas_recentes($registros[$chave] ?? [], $agora);
            if ($falhas === []) {
                unset($registros[$chave]);
            } else {
                $registros[$chave] = $falhas;
            }
            $restante = count($falhas) >= 5 ? ($falhas[0] + 900 - $agora) : 0;

            return [$registros, max(0, $restante)];
        }
    );

    if (is_int($bloqueio)) {
        return $bloqueio;
    }

    $falhas = vm_login_falhas_recentes($_SESSION['virtual_motors_login_falhas'] ?? [], $agora);
    $_SESSION['virtual_motors_login_falhas'] = $falhas;

    return count($falhas) >= 5 ? max(0, $falhas[0] + 900 - $agora) : 0;
}

function vm_login_registrar_falha(string $email): void
{
    $agora = time();
    $chave = vm_login_chave($email);

    $registrado = vm_login_com_registros(
        static function (array $registros) use ($chave, $agora): array {
            $falhas = vm_login_falhas_recentes($registros[$chave] ?? [], $agora);
            $falhas[] = $agora;
            $registros[$chave] = $falhas;

            return [$registros, true];
        }
    );

    if ($registrado !== true) {
        $falhas = vm_login_falhas_recentes($_SESSION['virtual_motors_login_falhas'] ?? [], $agora);
        $falhas[] = $agora;
        $_SESSION['virtual_motors_login_falhas'] = $falhas;
    }
}

function vm_login_limpar_falhas(string $email): void
{
    $chave = vm_login_chave($email);

    vm_login_com_registros(
        static function (array $registros) use ($chave): array {
            unset($registros[$chave]);

            return [$registros, true];
        }
    );
    unset($_SESSION['virtual_motors_login_falhas']);
}
