<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bienvenido a ReciclApp</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/login_register_style.css"> <style>
        /* Estilos específicos para la página de inicio, si los necesitas */
        body {
            background: linear-gradient(135deg, var(--auth-primary-color), var(--auth-secondary-color));
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            font-family: 'Poppins', sans-serif;
            color: var(--auth-text-color);
        }

        .hero-section {
            text-align: center;
            padding: 3rem;
            background-color: var(--auth-white);
            border-radius: var(--auth-border-radius);
            box-shadow: var(--auth-box-shadow);
            max-width: 600px;
            width: 90%;
        }

        .hero-section .logo {
            font-size: 3rem;
            font-weight: 700;
            color: var(--auth-dark-color);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .hero-section .logo i {
            color: var(--auth-primary-color);
            margin-right: 1rem;
        }

        .hero-section h1 {
            font-size: 2.5rem;
            color: var(--auth-dark-color);
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .hero-section p {
            font-size: 1.1rem;
            color: var(--auth-text-light);
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        .hero-buttons {
            display: flex;
            justify-content: center;
            gap: 1.5rem;
        }

        .hero-buttons .btn {
            display: inline-block;
            padding: 0.85rem 1.8rem;
            background-color: var(--auth-primary-color);
            color: var(--auth-white);
            text-decoration: none;
            border-radius: var(--auth-border-radius);
            font-size: 1rem;
            font-weight: 600;
            transition: background-color 0.2s ease, transform 0.2s ease;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .hero-buttons .btn:hover {
            background-color: #27ae60;
            transform: translateY(-2px);
        }

        .hero-buttons .btn.secondary {
            background-color: var(--auth-secondary-color);
        }

        .hero-buttons .btn.secondary:hover {
            background-color: #2980b9;
        }

        /* Responsive adjustments */
        @media (max-width: 480px) {
            .hero-section h1 {
                font-size: 2rem;
            }
            .hero-section p {
                font-size: 1rem;
            }
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            .hero-buttons .btn {
                width: 80%;
                margin-bottom: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="hero-section">
        <div class="logo">
            <i class="fas fa-recycle"></i> ReciclApp
        </div>
        <h1>Tu Aliado para un Mundo Más Verde</h1>
        <p>Únete a nuestra comunidad y haz la diferencia. Encuentra puntos de reciclaje, reporta tus entregas y canjea increíbles premios.</p>
        <div class="hero-buttons">
            <a href="login.php" class="btn">Iniciar Sesión</a>
            <a href="register.php" class="btn secondary">Regístrate</a>
        </div>
    </div>
</body>
</html>