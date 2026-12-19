<?php
session_start();

class DB
{
    public $type = [
        1 => "健康新知",
        2 => "菸害防治",
        3 => "癌症防治",
        4 => "慢性病防治"
    ];

    // private $dsn = "mysql:host=localhost;dbname=db01;charset=utf8";
    // private $table;
    // private $pdo;

    protected $pdo;
    protected $table;

    function __construct($table)
    {
        $this->table = $table;

        // 動態讀取 Railway 環境變數
        $host     = getenv('DB_HOST') ?: '127.0.0.1';
        $port     = getenv('DB_PORT') ?: '3306';
        $user     = getenv('DB_USERNAME') ?: 'root';
        $password = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '';

        // 指定該專案要使用的資料庫名稱
        $dbname   = 'db12';

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

        $this->pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    function all(...$arg)
    {
        $sql = " SELECT * FROM $this->table";
        if (isset($arg[0])) {
            if (is_array($arg[0])) {
                $where = $this->array2sql($arg[0]);
                $sql .= " WHERE " . join(" AND ", $where);
            } else {
                $sql .= $arg[0];
            }
        }
        if (isset($arg[1])) {
            $sql .= $arg[1];
        }
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    function find($id)
    {
        $sql = " SELECT * FROM $this->table ";
        if (is_array($id)) {
            $where = $this->array2sql($id);
            $sql .= " WHERE " . join(" AND ", $where);
        } else {
            $sql .= " WHERE `id` = '{$id}'";
        }
        return $this->pdo->query($sql)->fetch(PDO::FETCH_ASSOC);
    }

    function count(...$arg)
    {
        $sql = " SELECT count(*) FROM $this->table ";
        if (isset($arg[0])) {
            if (is_array($arg[0])) {
                $where = $this->array2sql($arg[0]);
                $sql .= " WHERE " . join(" AND ", $where);
            } else {
                $sql .= $arg[0];
            }
        }
        if (isset($arg[1])) {
            $sql .= $arg[1];
        }
        return $this->pdo->query($sql)->fetchColumn();
    }

    function del($id)
    {
        $sql = " DELETE FROM $this->table ";
        if (is_array($id)) {
            $where = $this->array2sql($id);
            $sql .= " WHERE " . join(" AND ", $where);
        } else {
            $sql .= " WHERE `id`='{$id}'";
        }
        return $this->pdo->exec($sql);
    }

    function sum($col, ...$arg)
    {
        $sql = " SELECT sum(`$col`) FROM $this->table";
        if (isset($arg[0])) {
            if (is_array($arg[0])) {
                $where = $this->array2sql($arg[0]);
                $sql .= " WHERE " . join(" AND ", $where);
            } else {
                $sql .= $arg[0];
            }
        }
        if (isset($arg[1])) {
            $sql .= $arg[1];
        }
        return $this->pdo->query($sql)->fetchColumn();
    }

    //很不熟
    function save($array)
    {
        if (isset($array['id'])) {
            $sql = " UPDATE $this->table";
            $set = $this->array2sql($array);
            $sql .= " SET " . join(", ", $set);
            $sql .= " WHERE `id`='{$array['id']}'";
            // } else {
            //     $sql = " INSERT INTO `{$this->table}`";
            //     $keys = array_keys($array);
            //     $sql .= "(`" . join("`,`", $keys) . "`)";
            //     $sql .= " VALUES ('" . join("','", $array) . "')";
            // }
        } else {
            // 1. 取得欄位名稱 (加上反引號避免保留字衝突)
            $keys = "`" . join("`, `", array_keys($array)) . "`";
            // 2. 取得值 (加上單引號)
            $values = "'" . join("', '", array_values($array)) . "'";
            // 3. 組合
            $sql = "INSERT INTO `{$this->table}` ($keys) VALUES ($values)";
        }
        return $this->pdo->exec($sql);
    }

    //還不熟悉
    private function array2sql($array)
    {
        $tmp = [];
        foreach ($array as $key => $value) {
            $tmp[] = "`$key`='$value'";
        }
        return $tmp;
    }
}

//還不熟悉
function q($sql)
{
    $host   = getenv('DB_HOST') ?: '127.0.0.1';
    $port   = getenv('DB_PORT') ?: '3306';
    $user   = getenv('DB_USERNAME') ?: 'root';
    $pass   = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '';
    $dbname = 'db12';

    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function to($url)
{
    header("location:" . $url);
}

//還不熟悉
function dd($array)
{
    echo "<pre>";
    print_r($array);
    echo "</pre>";
}

$Total = new DB('total');
$Mem = new DB('members');
$Post = new DB('post');
$Que = new DB('que');
$Log = new DB('log');

//很不熟，需要搞清楚邏輯
if (!isset($_SESSION['total']) || $_SESSION['total'] != date("Y-m-d")) {
    $today = $Total->find(['date' => date("Y-m-d")]);
    if (empty($today)) {
        $Total->save(['date' => date("Y-m-d"), 'total' => 1]);
    } else {
        $today['total'] = $today['total'] + 1;
        $Total->save($today);
    }
    $_SESSION['total'] = date("Y-m-d");
}
