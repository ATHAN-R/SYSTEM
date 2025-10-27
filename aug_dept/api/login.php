  <?php
  header("Access-Control-Allow-Origin: *");
  header("Access-Control-Allow-Headers: Content-Type");
  header("Access-Control-Allow-Methods: POST, OPTIONS");
  if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
      http_response_code(200);
      exit;
  }
  session_start();

  // api/login.php - robust login accepting form-data or JSON, with debug and CORS for localhost
  header("Access-Control-Allow-Origin: http://localhost");
  header("Access-Control-Allow-Methods: POST, OPTIONS");
  header("Access-Control-Allow-Headers: Content-Type");
  if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }
  header('Content-Type: application/json; charset=utf-8');

  if (session_status() === PHP_SESSION_NONE) session_start();

  function json_exit($arr){ echo json_encode($arr, JSON_UNESCAPED_UNICODE); exit; }

  $raw = file_get_contents('php://input');
  $debugPath = __DIR__ . '/debug.log';
  file_put_contents($debugPath, date('c') . " RAW: " . $raw . PHP_EOL, FILE_APPEND);

  $data = [];
  if (!empty($raw)) {
    $decoded = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE) $data = $decoded;
    else { parse_str($raw, $data); }
  }
  if (!empty($_POST)) $data = array_merge($data, $_POST);

  if (empty($data['username']) || empty($data['password'])) {
    // save debug
    file_put_contents($debugPath, date('c') . " PARSED: " . print_r($data, true) . PHP_EOL, FILE_APPEND);
    json_exit(['success'=>false,'message'=>'Username and password are required in request body.','debug'=>$data]);
  }

  // DB using PDO via db.php if present, else fallback mysqli
  $dbhost = '127.0.0.1';
  $dbname = 'aug_dept';
$dbuser = 'root';
$dbpass = '';


  $username = trim($data['username']);
  $password = $data['password'];

  try {
    $pdo = new PDO("mysql:host=$dbhost;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  } catch (Exception $e) {
    file_put_contents($debugPath, date('c') . " DBERR: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
    json_exit(['success'=>false,'message'=>'Database connection failed','error'=>$e->getMessage()]);
  }

  $stmt = $pdo->prepare('SELECT username, password_hash, role, fullname FROM users WHERE username = ? LIMIT 1');
  $stmt->execute([$username]);
  $user = $stmt->fetch();

  if ($user) {
    $dbPass = $user['password_hash'];
    // allow plain or hashed (dev)
    if ($password === $dbPass || (is_string($dbPass) && password_verify($password, $dbPass))) {
      $_SESSION['username'] = $user['username'];
      $_SESSION['role'] = $user['role'];
      $_SESSION['fullname'] = $user['fullname'];
      file_put_contents($debugPath, date('c') . " LOGIN OK: " . $username . PHP_EOL, FILE_APPEND);
      json_exit(['success'=>true,'message'=>'Login successful','username'=>$user['username'],'fullname'=>$user['fullname'],'role'=>strtolower($user['role'])]);
    } else {
      file_put_contents($debugPath, date('c') . " LOGIN FAIL PW: " . $username . PHP_EOL, FILE_APPEND);
      json_exit(['success'=>false,'message'=>'Invalid username or password.']);
    }
  } else {
    file_put_contents($debugPath, date('c') . " LOGIN FAIL NOUSER: " . $username . PHP_EOL, FILE_APPEND);
    json_exit(['success'=>false,'message'=>'Invalid username or password.']);
  }
  ?>