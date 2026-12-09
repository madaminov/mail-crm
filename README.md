# Mail CRM

Приём заявок с сайтов и просмотр их в админке.
Laravel 12 · PHP 8.2 · Inertia + Vue 3 · SQLite.

> Полная инструкция по установке и запуску появится в конце разработки (этап 10 в `PLAN.md`).

## API приёма заявок

### `POST /api/leads`

| Заголовок | Значение |
|---|---|
| `Content-Type` | `application/json` |
| `X-Api-Key` | ключ сайта — его показывают один раз при создании сайта или перевыпуске ключа |

Тело запроса — JSON. Поле `site` обязательно, нужен хотя бы один из `email` / `phone`.
Любые дополнительные поля (комментарий, UTM-метки и т.п.) тоже сохраняются в исходных данных заявки.

| Поле | Правила |
|---|---|
| `site` | обязательно; домен сайта (`wmz.ru`, `https://www.wmz.ru` — тоже подойдёт) |
| `name` | необязательно, до 255 символов |
| `email` | необязательно, корректный email |
| `phone` | необязательно, до 32 символов |

```bash
curl -X POST https://crm.example.ru/api/leads \
  -H "Content-Type: application/json" \
  -H "X-Api-Key: ВАШ_КЛЮЧ" \
  -d '{"name":"Иван Иванов","email":"test@mail.ru","phone":"+7946664224","site":"wmz.ru"}'
```

Ответы:

| Код | Когда | Тело |
|---|---|---|
| `201` | заявка принята | `{"status":"ok","id":123}` |
| `401` | неверный ключ, неизвестный или отключённый сайт, нет поля `site` | `{"status":"error","message":"…"}` |
| `422` | ошибки в данных | `{"message":"…","errors":{"email":["…"]}}` |
| `429` | больше 60 запросов в минуту с одного IP для одного сайта | `{"status":"error","message":"…"}`, заголовок `Retry-After` |

> **Отправляйте заявку с сервера сайта, а не из JavaScript в браузере.**
> Ключ, который лежит в коде страницы, видит любой посетитель — с ним можно
> завалить CRM фальшивыми заявками. CORS для `api/*` открыт, но использовать
> отправку из браузера стоит только если другого варианта нет.

Пример отправки с сервера на PHP:

```php
$response = file_get_contents('https://crm.example.ru/api/leads', false, stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\nX-Api-Key: " . getenv('MAIL_CRM_KEY'),
        'content' => json_encode([
            'site' => 'wmz.ru',
            'name' => $_POST['name'] ?? null,
            'email' => $_POST['email'] ?? null,
            'phone' => $_POST['phone'] ?? null,
            'message' => $_POST['message'] ?? null,
        ], JSON_UNESCAPED_UNICODE),
        'ignore_errors' => true,
    ],
]));
```

Если запрос вернул `401`, хотя ключ верный, проверьте, что тело — корректный JSON в UTF-8:
без поля `site` сайт не определить, и сервер отвечает так же, как на неверный ключ.
