<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Galería dinámica</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="container">
        <div class="home-container">
            <h1 class="main-title">
                Galería <span>Visual</span>
            </h1>

            <p class="subtitle">
                Imágenes cargadas automáticamente
            </p>
            <div class="navigation-grid">

                <?php
                $carpeta = __DIR__ . "/img/";
                $imagenes = glob($carpeta . "*.{jpg,jpeg,png,gif}", GLOB_BRACE);

                foreach ($imagenes as $img) {
                    echo '
                        <div class="nav-card gallery-card">
                            <img src="/img/' . basename($img) . '" class="card-img">
                            <p>' . basename($img) . '</p>
                        </div>
                    ';
                }
                ?>
            </div>
            <a href="index.html" class="btn-link btn-back">
                Volver
            </a>

        </div>

    </div>

</body>

</html>