<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';
require_once __DIR__ . '/../includes/csrf.php';

session_start();

// El formulario visual ahora es el SPA de React (/pbt-login).
// Este archivo queda solo como endpoint de autenticación (POST).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /pbt-login');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $db = getDB();

    $stmt = $db->prepare('SELECT id, email, password, nombre, rol FROM usuarios WHERE email = :email AND activo = 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['admin_email'] = $user['email'];
        $_SESSION['admin_nombre'] = $user['nombre'];
        $_SESSION['admin_rol'] = $user['rol'];
        header('Location: /admin/dashboard');
        exit;
    }

    if (empty($user) && !empty(ADMIN_PASSWORD_HASH) && password_verify($password, ADMIN_PASSWORD_HASH)) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        header('Location: /admin/dashboard');
        exit;
    }

    $error = 'Credenciales incorrectas';
    registrarLog('Intento de login fallido: ' . $email, 'WARNING');

    // Si el POST viene del SPA (fetch), responder JSON con 401
    // (devolver 200 con HTML haria que el cliente crea que el login tuvo exito)
    $esFetch = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch')
        || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

    if ($esFetch) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Credenciales incorrectas']);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?> Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        .gradient-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    </style>
</head>
<body class="bg-gray-900 min-h-screen flex items-center justify-center">
    <div class="w-full max-w-md mx-4">
        <div class="bg-gray-800 rounded-xl shadow-2xl overflow-hidden">
            <div class="gradient-bg p-8 text-center">
                <i class="fas fa-pen-nib text-4xl text-white mb-3"></i>
                <h1 class="text-2xl font-bold text-white"><?php echo SITE_NAME; ?></h1>
                <p class="text-purple-200 text-sm mt-1">Panel de Administracion</p>
            </div>

            <div class="p-8">
                <?php if ($error): ?>
                <div class="mb-6 p-4 bg-red-500/20 border border-red-500 rounded-lg text-red-300 text-sm flex items-center">
                    <i class="fas fa-exclamation-circle mr-3"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generarTokenCSRF(); ?>">
                    <div class="mb-4">
                        <label for="email" class="block text-sm font-medium text-gray-300 mb-2">
                            Correo electronico
                        </label>
                        <input type="email"
                               id="email"
                               name="email"
                               required
                               autofocus
                               class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:border-purple-500 transition"
                               placeholder="admin@inkbook.com">
                    </div>
                    <div class="mb-6">
                        <label for="password" class="block text-sm font-medium text-gray-300 mb-2">
                            Contrasena
                        </label>
                        <input type="password"
                               id="password"
                               name="password"
                               required
                               class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:border-purple-500 transition"
                               placeholder="Ingresa tu contrasena">
                    </div>

                    <button type="submit"
                            class="w-full gradient-bg text-white font-bold py-3 px-6 rounded-lg transition duration-300 hover:shadow-lg">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Iniciar Sesion
                    </button>
                </form>
            </div>
        </div>

        <p class="text-center text-gray-500 text-xs mt-6">
            <a href="/" class="hover:text-gray-300 transition">
                <i class="fas fa-arrow-left mr-1"></i> Volver al sitio web
            </a>
        </p>
    </div>
</body>
</html>
