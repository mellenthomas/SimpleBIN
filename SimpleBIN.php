<?php
try {
    // Path to the SQLite file – it will be created if it doesn't exist
    $dbPath = __DIR__ . '/bin.db';
    $pdo = new PDO("sqlite:$dbPath");
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$sql = <<<SQL
CREATE TABLE IF NOT EXISTS bin (
    id          TEXT,
    content     TEXT NOT NULL,
    expiration  DATE,
    readonce    TEXT,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);
SQL;

$pdo->exec($sql);

// Delete expired pastes
$delexp = "DELETE FROM bin WHERE expiration < datetime('now')";
$delstmt = $pdo->prepare($delexp);
$delstmt->execute();

// Handle POST
if($_SERVER['REQUEST_METHOD'] == 'POST'){
    if(isset($_POST["bin"]) && isset($_POST["expiration"])){
        $bin = htmlspecialchars($_POST["bin"]);
        $expiration = new DateTime($_POST["expiration"]);
        $expirationDate = $expiration->format('Y-m-d H:i:s'); //set SQLite type DateTime
        $readonce = $_POST["readonce"];
        $id = hash("crc32", $bin.$expirationDate.$readonce);//use CRC32 as id (short, but danger of duplicates) https://www.php.net/manual/en/function.hash.php => other hashes possible
        
        $insertSql = 'INSERT INTO bin (id, content, expiration, readonce) VALUES (:id, :content, :expiration, :readonce)';
        $stmt = $pdo->prepare($insertSql);
        $stmt->execute([
        ':id'           => $id,
        ':content'      => $bin,
        ':expiration'   => $expirationDate,
        ':readonce'     => $readonce
    ]);
    }
}

?>
<!doctype html>
<html lang="en-US">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width" />
    <style>
html { font-size: 16px; }
body {
    font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    background: #f4f7fb;
    color: #333;
    line-height: 1.5;
}
.container {
    max-width: 640px;
    margin: 3rem auto;
    padding: 2rem;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,.08);
}

h2 {
    text-align: center;
    margin-bottom: 1.5rem;
    color: #004060;
}

.field {
    margin-bottom: 1.25rem;
}
.field label {
    display: block;
    margin-bottom: .4rem;
    font-size: .95rem;
    color: #555;
}
.field input {
    width: 100%;
    padding: .55rem .75rem;
    font-size: .95rem;
    border: 1px solid #ccd0d5;
    border-radius: 4px;
    transition: border-color .2s, box-shadow .2s;
}
.field input:focus {
    outline: none;
    border-color: #004060;
    box-shadow: 0 0 0 3px rgba(59,130,246,.15);
}
.field textarea {
    width: 100%;
    padding: .55rem .75rem;
    font-size: .95rem;
    border: 1px solid #ccd0d5;
    border-radius: 4px;
    transition: border-color .2s, box-shadow .2s;
    resize: vertical;
}
.field textarea:focus {
    outline: none;
    border-color: #004060;
    box-shadow: 0 0 0 3px rgba(59,130,246,.15);
}

.btn-primary {
    width: 100%;
    padding: .65rem;
    font-size: 1rem;
    font-weight: 600;
    color: #fff;
    background: #004060;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    transition: background .2s;
}
.btn-primary:hover {
    background: #2563eb;
}

@media (max-width: 640px) {
    .container { padding: 1.5rem; }
}
    </style>
    <title>SimpleBIN</title>
  </head>
  <body>
    <div class="container">
<?php
    if(isset(array_keys($_GET)[0])){
    $id = array_keys($_GET)[0];
    $query = 'SELECT content FROM bin WHERE id==:id';
    $stmt = $pdo->prepare($query);
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if(isset($row["content"])){ // check if id exists
        echo "<div class='field'><textarea name='bin' id='bin' rows='20' readonly>";
        echo htmlspecialchars_decode($row["content"]);
        echo "</textarea></div>";
        $delexp = "DELETE FROM bin WHERE id==:id AND readonce==1"; 
        $delstmt = $pdo->prepare($delexp);
        try {
            $delstmt->execute([':id' => $id]);
        }catch (Throwable $e) {
            echo "Delete failed: " . $e->getMessage() . "\n";
        }
    }
    echo "<h2><a href='?'>New paste</a><h2>";
}else{
    if(isset($id)){echo "<a href='?$id'>$id</a>";}
    ?>
    <form method="POST">
        <h2>New paste</h2>
        <div class="field">
        <textarea name="bin" id="bin" rows="20"></textarea>
        </div>
        <div class="field">
        <label for="expiration">Expiration date</label>
        <input type="datetime-local" name="expiration" id="expiration" value="<?= substr(date('c', strtotime("+1 day")),0,16) ?>">
        </div>
        <div class="">
        <label for="readonce">Read once</label>
        <input type="hidden" id="readonce" name="readonce" value="0">
        <input type="checkbox" id="readonce" name="readonce" value="1">
        </div>
        <button type="submit" class="btn-primary">Submit</button>
    </form>
<?php 
}
?>
    </div>
  </body>
</html>
