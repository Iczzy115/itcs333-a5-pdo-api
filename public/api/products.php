<?php
declare(strict_types=1);

/**
 * ITCS333 A5 starter — implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

// TODO: implement GET (list + ?id=), POST, PUT ?id=, DELETE ?id=
// Return the correct HTTP status codes and JSON per the contract.
if($method === "GET"){
    if(isset($_GET["id"])){
        $id = filter_var($_GET["id"], FILTER_VALIDATE_INT);
        if($id === false || $id === null || $id < 1){
            http_response_code(404);
            echo json_encode(["error" => "not found"]);
            exit;
        }
        
        $stmt = $pdo -> prepare("SELECT * FROM products WHERE id =?");
        $stmt -> execute([$id]);
        $product = $stmt -> fetch();
        
        if(!$product){
            http_response_code(404);
            echo json_encode(["error" => "not found"]);
            exit;
        }
        echo json_encode($product);
        exit;
    }

    $stmt = $pdo -> prepare("SELECT * FROM products");
    $stmt -> execute();
    echo json_encode($stmt -> fetchAll());
    exit;
}

if($method === "POST"){
    $data = json_decode(file_get_contents("php://input"), true);
    $erorr = [];
    if(!is_array($data))
        $data = [];
    $name = $data["name"] ?? null;
    $price = $data["price"] ?? null;
    $stock = $data["stock"] ?? 0;
    
    if(!is_string($name) || trim($name) === "" || strlen($name) > 100)
        $erorr["name"] = "Name is required and must be 1-100 characters";

    if(!is_numeric($price) || !is_finite((float) $price) || (float) $price < 0)
        $erorr["price"] = "Price must be a number greater then or equal 0";
    
    if(filter_var($stock, FILTER_VALIDATE_INT) === false || (int)$stock < 0)
        $erorr["stock"] = "Stock must be a non-negative integer";

    if(!empty($erorr)){
        http_response_code(422);
        echo json_encode(["error" => "validation", "fields" => $erorr]);
        exit;
    }

    $stmt = $pdo -> prepare("INSERT INTO products (name, price, stock) VALUES (?, ?, ?)");
    $stmt -> execute([trim($name), (float) $price, (int) $stock]);

    $id = (int)$pdo -> lastInsertId();
    http_response_code(201);
    echo json_encode(["id" => $id, "name" => trim($name), "price" => (float) $price, "stock" => (int) $stock]);
    exit;
}

if($method === "PUT"){
    $id = filter_var($_GET["id"] ?? null, FILTER_VALIDATE_INT);

    if($id === false || $id === null || $id < 1){
        http_response_code(404);
        echo json_encode(["error" => "not found"]);
        exit;
    }

    $data = json_decode(file_get_contents("php://input"), true);

    if(!is_array($data))
        $data = [];

    $errors = [];

    $name = $data["name"] ?? null;
    $price = $data["price"] ?? null;
    $stock = $data["stock"] ?? 0;

    if(!is_string($name) || trim($name) === "" || strlen($name) > 100)
        $errors["name"] = "Invalid name";

    if(!is_numeric($price) || !is_finite((float)$price) || (float)$price < 0)
        $errors["price"] = "Invalid price";

    if(filter_var($stock, FILTER_VALIDATE_INT) === false || (int)$stock < 0)
        $errors["stock"] = "Invalid stock";

    if(!empty($errors)){
        http_response_code(422);
        echo json_encode(["error" => "validation", "fields" => $errors]);
        exit;
    }

    $stmt = $pdo->prepare(
        "UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?"
    );

    $stmt->execute([trim($name), (float)$price, (int)$stock, $id]);

    if($stmt->rowCount() === 0){
        $check = $pdo->prepare("SELECT id FROM products WHERE id = ?");
        $check->execute([$id]);

        if(!$check->fetch()){
            http_response_code(404);
            echo json_encode(["error" => "not found"]);
            exit;
        }
    }

    echo json_encode([
        "id" => $id,
        "name" => trim($name),
        "price" => (float)$price,
        "stock" => (int)$stock
    ]);

    exit;
}

if($method === "DELETE"){
    $id = filter_var($_GET["id"] ?? null, FILTER_VALIDATE_INT);
    if($id === false || $id === null || $id < 1){
        http_response_code(404);
        echo json_encode(["error" => "not found"]);
        exit;
    }

    $stmt = $pdo -> prepare("DELETE FROM products WHERE id = ?");
    $stmt -> execute([$id]);
    if($stmt -> rowCount() === 0){
        http_response_code(404);
        echo json_encode(["error" => "not found"]);
        exit;
    }

    echo json_encode(["deleted" => true]);
    exit;
}


http_response_code(501);
echo json_encode(['error' => 'not implemented']);
