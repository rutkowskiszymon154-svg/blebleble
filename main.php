<?php
// Włączamy sesję do przechowania wiadomości flash
session_start();

// Połączenie z bazą danych
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'baza';

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Błąd połączenia: " . $conn->connect_error);
}

$conn->set_charset("utf8");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php
    // wyświetlenie komunikatu z sesji (flash)
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        $color = $f['type'] === 'success' ? 'green' : 'red';
        echo "<p style='color: {$color};'>{$f['text']}</p>";
        unset($_SESSION['flash']);
    }
    ?>
    <h2>Dodaj nowy produkt</h2>
    <form method="POST" action="">
        <label for="name">Nazwa:</label>
        <input type="text" id="name" name="name" required>
        <br><br>
        <label for="amount">Ilość:</label>
        <input type="number" id="amount" name="amount" required>
        <br><br>
        <label for="kcal">Kalorie:</label>
        <input type="number" id="kcal" name="kcal" required>
        <br><br>
        <label for="bialko">Białko (g):</label>
        <input type="number" id="bialko" name="bialko" required>
        <br><br>
        <label for="tluszcze">Tłuszcze (g):</label>
        <input type="number" id="tluszcze" name="tluszcze" required>
        <br><br>
        <label for="weglowodany">Węglowodany (g):</label>
        <input type="number" id="weglowodany" name="weglowodany" required>
        <br><br>

        <button type="submit">Dodaj</button>
    </form>
    <?php
    // Obsługa INSERT gdy formularz zostanie wysłany (bezpiecznie, prepared statement)
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $name = trim($_POST["name"] ?? '');
        $amount = (int)($_POST["amount"] ?? 0);
        $kcal = isset($_POST["kcal"]) ? (int)$_POST["kcal"] : null;
        $bialko = isset($_POST["bialko"]) ? (float)$_POST["bialko"] : null;
        $tluszcze = isset($_POST["tluszcze"]) ? (float)$_POST["tluszcze"] : null;
        $weglowodany = isset($_POST["weglowodany"]) ? (float)$_POST["weglowodany"] : null;

        // Podstawowa walidacja
        if ($name === '' || $amount <= 0) {
            $_SESSION['flash'] = ['type' => 'error', 'text' => 'Nieprawidłowe dane: podaj nazwę i poprawną ilość.'];
        } else {
            // Prepared statement (bezpieczeństwo przed SQL injection)
            $stmt = $conn->prepare("INSERT INTO pierwsza (name, amount, kcal, bialko, tluszcze, weglowodany) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param('sidddd', $name, $amount, $kcal, $bialko, $tluszcze, $weglowodany);
                if ($stmt->execute()) {
                    $_SESSION['flash'] = ['type' => 'success', 'text' => 'Rekord został dodany pomyślnie!'];
                } else {
                    $_SESSION['flash'] = ['type' => 'error', 'text' => 'Błąd wykonania: ' . $stmt->error];
                }
                $stmt->close();
            } else {
                $_SESSION['flash'] = ['type' => 'error', 'text' => 'Błąd przygotowania zapytania: ' . $conn->error];
            }
        }

        // PRG: przekierowanie aby uniknąć ponownego przesłania formularza
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
    ?>
    
        <!-- Sekcja wyboru i wyświetlenia produktu -->
        <h2>Wyświetl szczegóły produktu</h2>
        <form method="GET" action="">
            <label for="prod_id">Produkt:</label>
            <select id="prod_id" name="prod_id">
                <option value="">-- Wybierz --</option>
                <?php
                // pobierz listę produktów do selecta
                $res = $conn->query("SELECT id, name FROM pierwsza ORDER BY name");
                if ($res && $res->num_rows > 0) {
                    while ($r = $res->fetch_assoc()) {
                        $sel = (isset($_GET['prod_id']) && $_GET['prod_id'] == $r['id']) ? ' selected' : '';
                        echo "<option value='" . $r['id'] . "'$sel>" . htmlspecialchars($r['name']) . "</option>";
                    }
                }
                ?>
            </select>
            <button type="submit">Pokaż</button>
        </form>

        <?php
        // jeśli wybrano produkt, pobierz i wyświetl dane
        if (!empty($_GET['prod_id'])) {
                $pid = (int)$_GET['prod_id'];
                $stmt2 = $conn->prepare("SELECT name, amount, kcal, bialko, tluszcze, weglowodany FROM pierwsza WHERE id = ?");
            if ($stmt2) {
                    $stmt2->bind_param('i', $pid);
                $stmt2->execute();
                $stmt2->bind_result($n, $a, $k, $b, $t, $w);
                if ($stmt2->fetch()) {
                    echo "<div class=\"produkt-dane\">";
                    echo "<p><strong>Nazwa:</strong> " . htmlspecialchars($n) . "</p>";
                    echo "<p><strong>Ilość:</strong> " . htmlspecialchars($a) . "</p>";
                    echo "<p><strong>Kalorie:</strong> " . htmlspecialchars($k) . "</p>";
                    echo "<p><strong>Białko:</strong> " . htmlspecialchars($b) . " g</p>";
                    echo "<p><strong>Tłuszcze:</strong> " . htmlspecialchars($t) . " g</p>";
                    echo "<p><strong>Węglowodany:</strong> " . htmlspecialchars($w) . " g</p>";
                    echo "</div>";
                } else {
                    echo "<p>Produkt nie został znaleziony.</p>";
                }
                $stmt2->close();
            }
        }
        ?>
    
</body>
</html>

<?php
// Zamknięcie połączenia z bazą danych
$conn->close();

?>
