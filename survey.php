<?php
date_default_timezone_set('Europe/Kiev');

// Питання анкети та варіанти відповідей
$questions = [
    'q1' => [
        'text'    => 'Як часто ви користуєтеся чат-ботами для навчання?',
        'options' => ['Щодня', 'Кілька разів на тиждень', 'Рідко', 'Не користуюся'],
    ],
    'q2' => [
        'text'    => 'Для чого ви найчастіше їх використовуєте?',
        'options' => ['Пояснення матеріалу', 'Написання коду', 'Переклад', 'Інше'],
    ],
    'q3' => [
        'text'    => 'Чи перевіряєте ви відповіді чат-бота?',
        'options' => ['Завжди', 'Іноді', 'Ніколи'],
    ],
    'q4' => [
        'text'    => 'Що б ви хотіли покращити в чат-ботах?',
        'options' => [], // порожній список означає текстову відповідь
    ],
];

// Захист від вставки HTML-коду на сторінку
function e($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Безпечне отримання значення з форми
function field($key) {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
}

$errors = [];
$sentAt = null;
$name = field('name');
$email = field('email');
$answers = [];

foreach ($questions as $id => $question) {
    $answers[$id] = field($id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Перевірка даних
    if ($name === '') {
        $errors[] = 'Вкажіть ім’я.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Вкажіть правильний email.';
    }
    foreach ($questions as $id => $question) {
        $valid = $question['options']
            ? in_array($answers[$id], $question['options'], true)
            : $answers[$id] !== '';
        if (!$valid) {
            $errors[] = 'Дайте відповідь на питання: ' . $question['text'];
        }
    }

    // Збереження відповіді у файл
    if (!$errors) {
        $now = new DateTime();
        $data = [
            'date'    => $now->format('d.m.Y H:i:s'),
            'name'    => $name,
            'email'   => $email,
            'answers' => [],
        ];
        foreach ($questions as $id => $question) {
            $data['answers'][] = [
                'question' => $question['text'],
                'answer'   => $answers[$id],
            ];
        }

        $dir = __DIR__ . '/survey';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        // Забороняємо відкривати відповіді через браузер (для сервера Apache)
        if (!file_exists($dir . '/.htaccess')) {
            file_put_contents($dir . '/.htaccess', "Require all denied\n");
        }

        // Ім'я файлу містить дату й час; випадковий хвіст захищає від збігів
        $file = $dir . '/' . $now->format('Y-m-d_H-i-s') . '_' . bin2hex(random_bytes(3)) . '.json';
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        if ($json !== false && file_put_contents($file, $json) !== false) {
            $sentAt = $data['date'];
        } else {
            $errors[] = 'Не вдалося зберегти відповідь. Перевірте права на папку survey.';
        }
    }
}

// Якщо форму надіслано через XMLHttpRequest, повертаємо лише JSON
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['errors' => $errors, 'sentAt' => $sentAt], JSON_UNESCAPED_UNICODE);
    exit;
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Анкета опитування</title>
    <style>
        body { font-family: Arial, sans-serif; background: #eef2f7; color: #1f2937; padding: 16px; }
        main { max-width: 600px; margin: 0 auto; background: #fff; padding: 24px; border-radius: 12px; }
        fieldset { margin: 16px 0; border: 1px solid #cbd5e1; border-radius: 8px; }
        label { display: block; margin: 8px 0; }
        input[type="text"], input[type="email"], textarea {
            width: 100%; box-sizing: border-box; padding: 8px; margin-top: 4px;
        }
        button { padding: 10px 20px; border: none; border-radius: 8px; background: #2563eb; color: #fff; cursor: pointer; }
        .error { color: #b91c1c; }
        .success { color: #15803d; }
    </style>
</head>
<body>
<main>
    <h1>Опитування: інтелектуальні чат-боти в навчанні</h1>

    <?php if ($sentAt): ?>
        <h2 class="success">Дякуємо, <?= e($name) ?>! Відповідь збережено.</h2>
        <p>Дата та час заповнення форми: <strong><?= e($sentAt) ?></strong></p>
        <p><a href="survey.php">Заповнити ще раз</a></p>
    <?php else: ?>
        <?php foreach ($errors as $error): ?>
            <p class="error"><?= e($error) ?></p>
        <?php endforeach; ?>

        <div id="result"></div>

        <form id="survey" method="post" action="survey.php">
            <label>Ім’я:
                <input type="text" name="name" value="<?= e($name) ?>" required>
            </label>
            <label>Email:
                <input type="email" name="email" value="<?= e($email) ?>" required>
            </label>

            <?php foreach ($questions as $id => $question): ?>
                <fieldset>
                    <legend><?= e($question['text']) ?></legend>
                    <?php if ($question['options']): ?>
                        <?php foreach ($question['options'] as $option): ?>
                            <label>
                                <input type="radio" name="<?= $id ?>" value="<?= e($option) ?>"
                                    <?= $answers[$id] === $option ? 'checked' : '' ?> required>
                                <?= e($option) ?>
                            </label>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <textarea name="<?= $id ?>" rows="4" required><?= e($answers[$id]) ?></textarea>
                    <?php endif; ?>
                </fieldset>
            <?php endforeach; ?>

            <button type="submit">Надіслати</button>
        </form>
    <?php endif; ?>

</main>
<script>
    const form = document.getElementById('survey');
    const result = document.getElementById('result');

    // Додає абзац із текстом у блок результату
    function show(text, type) {
        const p = document.createElement('p');
        p.className = type;
        p.textContent = text;
        result.appendChild(p);
    }

    if (form) {
        form.addEventListener('submit', event => {
            event.preventDefault(); // сторінка не перезавантажується

            const button = form.querySelector('button');
            button.disabled = true;
            result.textContent = '';

            const fail = () => {
                button.disabled = false;
                show('Не вдалося надіслати анкету.', 'error');
            };

            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'survey.php');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

            xhr.onload = () => {
                let data;
                try {
                    data = JSON.parse(xhr.responseText);
                } catch (e) {
                    return fail();
                }
                button.disabled = false;

                if (data.sentAt) {
                    form.reset();
                    show('Дякуємо! Відповідь збережено.', 'success');
                    show('Дата та час заповнення форми: ' + data.sentAt, 'success');
                } else {
                    data.errors.forEach(error => show(error, 'error'));
                }
                result.scrollIntoView();
            };
            xhr.onerror = fail;
            xhr.send(new FormData(form));
        });
    }
</script>
</body>
</html>
