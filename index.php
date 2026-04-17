<?php
// ==================== ЛАБОРАТОРНАЯ РАБОТА №10 ====================
$student_surname = "Чуфаров";
$student_name = "Сергей";
$student_patronymic = "Борисович";
$student_group = "241-351";
$lab_number = "10";
$lab_title = "Калькулятор. Сессии.";
$page_title = "$student_surname $student_name $student_patronymic, $student_group, ЛР №$lab_number: $lab_title";

// ==================== СЕССИЯ (ОБЯЗАТЕЛЬНО В САМОМ НАЧАЛЕ) ====================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Инициализация истории и счётчика
if (!isset($_SESSION['history'])) {
    $_SESSION['history'] = [];
    $_SESSION['iteration'] = 0;
}
$_SESSION['iteration']++;

// ==================== ФУНКЦИЯ ПРОВЕРКИ ЧИСЛА ====================
function isnum($str) {
    $str = trim($str);
    if ($str === '') return false;
    if ($str[0] === '-') $str = substr($str, 1);
    if ($str === '') return false;
    if ($str[0] === '.') return false;
    if ($str[strlen($str)-1] === '.') return false;
    if ($str[0] === '0' && strlen($str) > 1 && $str[1] !== '.') return false;
    $dot = 0;
    for ($i = 0; $i < strlen($str); $i++) {
        $ch = $str[$i];
        if ($ch === '.') { $dot++; if ($dot > 1) return false; }
        elseif (!($ch >= '0' && $ch <= '9')) return false;
    }
    return true;
}

// ==================== ВЫЧИСЛЕНИЕ БЕЗ СКОБОК ====================
function calculate($expr) {
    $expr = trim($expr);
    if ($expr === '') return 'Пустое выражение';
    if (isnum($expr)) return (float)$expr;
    
    // Сложение
    $parts = explode('+', $expr);
    if (count($parts) > 1) {
        $sum = 0;
        foreach ($parts as $p) {
            $v = calculate($p);
            if (!is_numeric($v)) return $v;
            $sum += $v;
        }
        return $sum;
    }
    
    // Вычитание (учитываем отрицательные числа)
    // Ищем минус, который не является частью отрицательного числа в начале
    $len = strlen($expr);
    $pos = 1;
    $found = false;
    while ($pos < $len) {
        if ($expr[$pos] === '-' && !($expr[$pos-1] === 'e' || $expr[$pos-1] === 'E')) {
            $found = true;
            break;
        }
        $pos++;
    }
    if ($found) {
        $left = substr($expr, 0, $pos);
        $right = substr($expr, $pos+1);
        $lval = calculate($left);
        if (!is_numeric($lval)) return $lval;
        $rval = calculate($right);
        if (!is_numeric($rval)) return $rval;
        return $lval - $rval;
    }
    
    // Умножение
    $parts = explode('*', $expr);
    if (count($parts) > 1) {
        $prod = 1;
        foreach ($parts as $p) {
            $v = calculate($p);
            if (!is_numeric($v)) return $v;
            $prod *= $v;
        }
        return $prod;
    }
    
    // Деление
    $parts = preg_split('/[\/:]/', $expr);
    if (count($parts) > 1) {
        $res = calculate($parts[0]);
        if (!is_numeric($res)) return $res;
        for ($i = 1; $i < count($parts); $i++) {
            $div = calculate($parts[$i]);
            if (!is_numeric($div)) return $div;
            if ($div == 0) return 'Деление на ноль';
            $res /= $div;
        }
        return $res;
    }
    
    return 'Недопустимые символы';
}

// ==================== ПРОВЕРКА СКОБОК ====================
function validateBrackets($expr) {
    $balance = 0;
    for ($i = 0; $i < strlen($expr); $i++) {
        if ($expr[$i] === '(') $balance++;
        elseif ($expr[$i] === ')') {
            $balance--;
            if ($balance < 0) return false;
        }
    }
    return $balance === 0;
}

// ==================== ВЫЧИСЛЕНИЕ СО СКОБКАМИ ====================
function calculateSq($expr) {
    if (!validateBrackets($expr)) return 'Неправильная расстановка скобок';
    $first = strpos($expr, '(');
    if ($first === false) return calculate($expr);
    $balance = 1;
    $pos = $first + 1;
    while ($balance > 0 && $pos < strlen($expr)) {
        if ($expr[$pos] === '(') $balance++;
        elseif ($expr[$pos] === ')') $balance--;
        $pos++;
    }
    $close = $pos - 1;
    $left = substr($expr, 0, $first);
    $middle = substr($expr, $first+1, $close-$first-1);
    $right = substr($expr, $close+1);
    $midVal = calculateSq($middle);
    if (!is_numeric($midVal)) return $midVal;
    $newExpr = $left . $midVal . $right;
    return calculateSq($newExpr);
}

// ==================== ОБРАБОТКА ФОРМЫ ====================
$result = null;
$error = false;
$showResult = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['expr'])) {
    $expr = trim($_POST['expr']);
    $iterForm = isset($_POST['iteration']) ? (int)$_POST['iteration'] : 0;
    
    // Проверка, что это не повторная отправка (F5)
    if ($iterForm + 1 == $_SESSION['iteration']) {
        $calc = calculateSq($expr);
        if (is_numeric($calc)) {
            $result = $calc;
            $error = false;
        } else {
            $result = $calc;
            $error = true;
        }
        // Сохраняем в историю
        $_SESSION['history'][] = $expr . ' = ' . $result;
        $showResult = true;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo-container">
                <svg width="50" height="50" viewBox="0 0 100 100">
                    <rect x="20" y="60" width="60" height="15" fill="white" rx="3"/>
                    <rect x="30" y="25" width="8" height="35" fill="white"/>
                    <rect x="45" y="25" width="8" height="35" fill="white"/>
                    <rect x="60" y="25" width="8" height="35" fill="white"/>
                    <polygon points="20,25 50,5 80,25" fill="white" stroke="white" stroke-width="2"/>
                    <text x="50" y="75" font-size="14" text-anchor="middle" fill="#3498db" font-family="Arial" font-weight="bold">МПУ</text>
                </svg>
                <div class="logo-text">
                    <?php echo "$student_surname $student_name $student_patronymic"; ?><br>
                    <small><?php echo "$student_group, ЛР №$lab_number"; ?></small>
                </div>
            </div>
        </div>
    </header>

<main>
        <section>
            <h1>🧮 Калькулятор</h1>
            <?php if ($showResult && isset($result)): ?>
                <div class="result-box <?php echo $error ? 'result-error' : ''; ?>">
                    <?php echo $error ? '❌ Ошибка: ' . $result : '✅ Результат: ' . $result; ?>
                </div>
            <?php endif; ?>
            <form method="post">
                <input type="text" name="expr" placeholder="2+3*4 или (5-2)*3" required>
                <input type="hidden" name="iteration" value="<?php echo $_SESSION['iteration']; ?>">
                <button type="submit">Вычислить</button>
            </form>
            <div class="history">
                <h3>📜 История</h3>
                <?php if (empty($_SESSION['history'])): ?>
                    <p>— пусто —</p>
                <?php else: ?>
                    <?php foreach ($_SESSION['history'] as $entry): ?>
                        <div><?php echo htmlspecialchars($entry); ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>


    <footer id="footer">
        <div class="footer-container">
            <div class="footer-info">
                <p><?php echo "$student_surname $student_name $student_patronymic, $student_group"; ?></p>
                <p>ЛР №<?php echo $lab_number; ?></p>
            </div>
            <div class="footer-date">
                <p>Сформировано <?php 
                    date_default_timezone_set('Europe/Moscow');
                    echo date('d.m.Y в H:i:s'); 
                ?></p>
            </div>
        </div>
    </footer>
</body>
</html>