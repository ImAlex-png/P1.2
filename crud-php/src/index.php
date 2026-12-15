<?php
// Identificar el contenedor que atiende la petición
$hostname = gethostname() ?: 'desconocido';

// Enviar la cabecera antes de generar cualquier HTML
header('X-Node: ' . $hostname);

$mensaje_conexion = '';

try {
    require_once __DIR__ . '/config/DatabaseService.php';

    $databaseService = new DatabaseService();
    $connection = $databaseService->getConnection();

    if ($connection) {
        $mensaje_conexion = "
            <div class='alert success'>
                Conexión a la base de datos: ¡EXITOSA!
            </div>";
    }
} catch (Exception $e) {
    $mensaje_conexion = "
        <div class='alert error'>
            Error de conexión con la base de datos.
        </div>";
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tienda ElectroLitrona</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            color: #1f2937;
            margin: 0;
            padding: 30px;
            text-align: center;
        }

        .container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            max-width: 500px;
            margin: 40px auto;
            box-shadow: 0 5px 15px rgba(0, 0, 0, .1);
        }

        button {
            display: block;
            width: 100%;
            padding: 12px;
            margin: 12px 0;
            border: none;
            border-radius: 6px;
            background: #4f46e5;
            color: white;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background: #4338ca;
        }

        .alert {
            padding: 12px;
            margin: 15px 0;
            border-radius: 6px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .hostname {
            padding: 12px;
            background: #e0e7ff;
            border-radius: 6px;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <div class="container">

        <h1>Tienda ElectroLitrona</h1>

        <p class="hostname">
            Servidor activo:
            <?= htmlspecialchars($hostname, ENT_QUOTES, 'UTF-8') ?>
        </p>

        <?= $mensaje_conexion ?>

        <button onclick="window.location.href='usuarios/listar.php'">
            Consultar clientes
        </button>

        <button onclick="window.location.href='usuarios/crear.php'">
            Insertar un cliente
        </button>

        <button onclick="window.location.href='usuarios/editar.php'">
            Editar un cliente
        </button>

        <button onclick="window.location.href='usuarios/eliminar.php'">
            Eliminar un cliente
        </button>

    </div>
</body>
</html>
