<?php

/**
 * Отправка заявки с сайта в Mail CRM.
 *
 * Как подключить:
 * 1. Скопируйте этот файл на сервер сайта (рядом с обработчиком формы).
 * 2. Впишите адрес CRM, домен сайта и API-ключ в настройки ниже.
 *    Ключ лучше хранить в переменной окружения MAILCRM_KEY, а не в коде.
 * 3. В обработчике формы подключите файл и вызовите mailcrm_send_lead():
 *
 *    require_once __DIR__.'/mailcrm-send.php';
 *
 *    $result = mailcrm_send_lead([
 *        'name' => $_POST['name'] ?? '',
 *        'email' => $_POST['email'] ?? '',
 *        'phone' => $_POST['phone'] ?? '',
 *        'message' => $_POST['message'] ?? '',   // любые свои поля тоже сохранятся
 *    ]);
 *
 *    if (! $result['ok']) {
 *        // Заявка не дошла до CRM: причина в $result['error'] (она же записана в лог сервера).
 *        // Не теряйте заявку — например, отправьте её себе на почту.
 *    }
 *
 * Вызывайте только на сервере (PHP). Ключ нельзя вставлять в JavaScript страницы —
 * его увидит любой посетитель. Нужен хотя бы один контакт: email или телефон.
 * Работает на PHP 7.0+, с расширением curl или без него.
 */

// ── Настройки ──────────────────────────────────────────────────────────────
if (! defined('MAILCRM_URL')) {
    define('MAILCRM_URL', 'https://crm.example.ru/api/leads');  // адрес API вашей CRM
}
if (! defined('MAILCRM_SITE')) {
    define('MAILCRM_SITE', 'site-pro.ru');                           // домен, как он добавлен в CRM
}
if (! defined('MAILCRM_KEY')) {
    define('MAILCRM_KEY', getenv('MAILCRM_KEY') ?: 'ВАШ_API_КЛЮЧ');
}
// ───────────────────────────────────────────────────────────────────────────

if (! function_exists('mailcrm_send_lead')) {
    /**
     * Отправляет заявку в CRM.
     *
     * @param  array  $fields  name, email, phone и любые дополнительные поля
     * @return array ['ok' => bool, 'id' => int|null, 'status' => int, 'error' => string|null]
     */
    function mailcrm_send_lead(array $fields)
    {
        // Пустые поля не отправляем, строки чистим от пробелов по краям
        $data = [];
        foreach ($fields as $key => $value) {
            if (is_string($value)) {
                $value = trim($value);
            }
            if ($value !== '' && $value !== null) {
                $data[$key] = $value;
            }
        }
        $data['site'] = MAILCRM_SITE;

        if (empty($data['email']) && empty($data['phone'])) {
            return mailcrm_result(false, 0, null, 'Нужен email или телефон.');
        }

        $body = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            return mailcrm_result(false, 0, null, 'Не удалось собрать JSON: '.json_last_error_msg());
        }

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'X-Api-Key: '.MAILCRM_KEY,
        ];

        // Короткие таймауты: если CRM недоступна, форма на сайте не должна зависать
        if (function_exists('curl_init')) {
            $ch = curl_init(MAILCRM_URL);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 5,
            ]);
            $response = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $transportError = $response === false ? curl_error($ch) : null;
            curl_close($ch);
        } else {
            $response = @file_get_contents(MAILCRM_URL, false, stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", $headers),
                    'content' => $body,
                    'timeout' => 5,
                    'ignore_errors' => true,   // тело ответа нужно и при ошибках 4xx
                ],
            ]));
            $status = 0;
            if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
                $status = (int) $m[1];
            }
            $transportError = $response === false ? 'Нет соединения с CRM.' : null;
        }

        if ($transportError !== null) {
            return mailcrm_result(false, $status, null, 'Ошибка соединения: '.$transportError);
        }

        $json = json_decode((string) $response, true);

        if ($status === 201 && isset($json['id'])) {
            return mailcrm_result(true, $status, (int) $json['id'], null);
        }

        // 401 — неверный ключ или домен, 422 — ошибки в полях, 429 — слишком часто
        if (! empty($json['errors']) && is_array($json['errors'])) {
            $error = implode(' ', array_merge(...array_values($json['errors'])));
        } else {
            $error = isset($json['message']) ? $json['message'] : 'CRM ответила кодом '.$status.'.';
        }

        return mailcrm_result(false, $status, null, $error);
    }

    function mailcrm_result($ok, $status, $id, $error)
    {
        if (! $ok) {
            error_log('Mail CRM: заявка не отправлена ('.$status.'): '.$error);
        }

        return ['ok' => $ok, 'id' => $id, 'status' => $status, 'error' => $error];
    }
}
