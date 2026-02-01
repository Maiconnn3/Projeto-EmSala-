<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" />
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
    <title>Reservas de Salas</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            overflow-x: hidden;
        }

        .user-info img {
            max-width: 240px;
            height: auto;
            margin-bottom: 20px;
        }

        .image-container img {
            width: 100%;
            max-width: 600px;
            margin-bottom: 20px;
        }

        .section-title img {
            max-height: 60px;
            margin-right: 10px;
        }

        .logo-top {
            width: 100%;
            padding: 10px;
            background-color: #f8f8f8;
            border-bottom: 1px solid #ccc;
            position: fixed;
            top: 0;
            z-index: 1000;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo-top .logo {
            height: 80px;
        }

        .controls-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .toggle-btn {
            cursor: pointer;
            width: 40px;
            height: 40px;
            display: none;
        }

        .logout-button {
            display: flex;
            align-items: center;
        }

        .logout-button a {
            display: flex;
            align-items: center;
            padding: 8px 16px;
            background-color: #dc3545;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            transition: background-color 0.3s ease;
        }

        .logout-button a:hover {
            background-color: #c82333;
        }

        .logout-button img {
            height: 24px;
            margin-right: 8px;
        }

        .main-container {
            margin-top: 100px;
            position: relative;
            width: 100%;
            height: calc(100vh - 100px);
            overflow-x: hidden;
            display: flex;
        }

        .sidebar {
            transition: transform 0.3s ease;
            position: fixed;
            top: 100px;
            bottom: 0;
            width: 250px;
            z-index: 100;
        }

        .sidebar-left {
            left: 0;
            background-color: #4A5568;
            color: white;
        }

        .sidebar-right {
            right: 0;
            background-color: #E2E8F0;
        }

        .content {
            transition: all 0.3s ease;
            padding: 20px;
            margin: 0 250px;
            width: 100%;
        }

        @media (max-width: 768px) {
            .toggle-btn {
                display: block;
            }

            .sidebar {
                width: 50%;
                transform: translateX(-100%);
            }

            .sidebar-right {
                transform: translateX(100%);
            }

            .sidebar-visible {
                transform: translateX(0);
            }

            .content {
                margin: 0;
                padding: 10px;
                transition: margin 0.3s ease;
            }

            .content-left-visible {
                margin-left: 50%;
            }

            .content-right-visible {
                margin-right: 50%;
            }

            .content-both-visible {
                opacity: 0;
                pointer-events: none;
            }
        }

        .schedule-container {
            padding: 15px;
        }

        .schedule-folder {
            margin-bottom: 15px;
        }

        .folder-header {
            background-color: #4A5568;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: background-color 0.3s ease;
        }

        .folder-header:hover {
            background-color: #2D3748;
        }

        .folder-header img {
            width: 20px;
            height: 20px;
            transition: transform 0.3s ease;
        }

        .folder-header.active img {
            transform: rotate(90deg);
        }

        .folder-content {
            background-color: #EDF2F7;
            border-radius: 0 0 5px 5px;
            overflow: hidden;
            max-height: 0;
            transition: max-height 0.3s ease-out;
        }

        .folder-content.active {
            max-height: 500px;
            transition: max-height 0.3s ease-in;
        }

        .time-slot {
            padding: 10px 15px;
            border-bottom: 1px solid #CBD5E0;
            display: flex;
            align-items: center;
        }

        .time-slot:last-child {
            border-bottom: none;
        }

        .time-slot img {
            width: 16px;
            height: 16px;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="logo-top">
        <img src="Emsala_logo.png" alt="Logo Emsala" class="logo" />
        <div class="controls-container">
            <img src="Em_icos_ex1.png" alt="Expandir barra lateral" class="toggle-btn" id="toggle-sidebar-left" />
            <img src="Em_icos_ex2.png" alt="Mostrar lista de horários" class="toggle-btn" id="toggle-sidebar-right" />
            <div class="logout-button">
                <a href="login.php" class="flex items-center">
                    <img src="Em_icos_out.png" alt="Ícone sair" />
                    Sair
                </a>
            </div>
        </div>
    </div>

    <div class="main-container">
        <div id="sidebar-left" class="sidebar sidebar-left">
            <div class="user-info text-center p-4">
                <img src="Em_icos_ft.png" alt="Foto do usuário" />
                <p><strong>Nome:</strong> Jean Maroni</p>
                <p><strong>Status:</strong> Em curso</p>
                <p><strong>RA:</strong> 123456789</p>
                <p><strong>Unidade:</strong> São Sebastião</p>
                <p><strong>Curso:</strong> Gestão em T.I</p>
                <p><strong>Turno:</strong> Noturno</p>
                <p><strong>Semestre:</strong> 5º</p>
            </div>
        </div>
<-!
        <div id="content" class="content">
            <div class="image-container flex flex-col items-center mb-6">
                <img src="planta.jpg" class="img-fluid" alt="Planta 1" />
                <img src="planta2F.jpg" class="img-fluid" alt="Planta 2" />
            </div>
            <div class="bg-gray-300 p-4 rounded">
                <div class="section-title flex items-center mb-4">
                    <img src="Em_icos_c.png" alt="Ícone salas disponíveis" />
                    <h2 class="text-x10 font-bold">Salas Disponíveis:</h2>
                </div>
                <div class="section-title flex items-center">
                    <img src="Em_icos_w.png" alt="Ícone salas ocupadas" />
                    <h2 class="text-x10 font-bold">Salas Ocupadas:</h2>
                </div>
            </div>
        </div>

        <div id="sidebar-right" class="sidebar sidebar-right">
            <h3 class="text-lg font-semibold mb-2 text-center">Horários</h3>
            <div class="schedule-container">

                <div class="schedule-folder">
                    <div class="folder-header" onclick="toggleFolder(this)">
                        <span>Noturno</span>
                        <img src="Em_icos_ex2.png" alt="Expandir" />
                    </div>
                    <div class="folder-content">
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>18:00</span>
                        </div>
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>20:40</span>
                        </div>
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Intervalo" />
                            <span>Intervalo</span>
                        </div>
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Intervalo" />
                            <span>21:00</span>
                        </div>
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>22:00</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.3/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        let sidebarLeftVisible = false;
        let sidebarRightVisible = false;

        function updateLayout() {
            const content = document.getElementById('content');
            const sidebarLeft = document.getElementById('sidebar-left');
            const sidebarRight = document.getElementById('sidebar-right');

            // Apenas para mobile
            if (window.innerWidth <= 768) {
                sidebarLeft.classList.toggle('sidebar-visible', sidebarLeftVisible);
                sidebarRight.classList.toggle('sidebar-visible', sidebarRightVisible);

                content.classList.remove('content-left-visible', 'content-right-visible', 'content-both-visible');

                if (sidebarLeftVisible && sidebarRightVisible) {
                    content.classList.add('content-both-visible');
                } else if (sidebarLeftVisible) {
                    content.classList.add('content-left-visible');
                } else if (sidebarRightVisible) {
                    content.classList.add('content-right-visible');
                }
            }
        }

        document.getElementById('toggle-sidebar-left').addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                sidebarLeftVisible = !sidebarLeftVisible;
                if (sidebarLeftVisible && sidebarRightVisible) {
                    sidebarRightVisible = false;
                }
                updateLayout();
            }
        });

        document.getElementById('toggle-sidebar-right').addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                sidebarRightVisible = !sidebarRightVisible;
                if (sidebarLeftVisible && sidebarRightVisible) {
                    sidebarLeftVisible = false;
                }
                updateLayout();
            }
        });

        // Atualiza o layout quando a janela é redimensionada
        window.addEventListener('resize', updateLayout);

        function toggleFolder(header) {
            header.classList.toggle('active');
            const content = header.nextElementSibling;
            content.classList.toggle('active');
        }
    </script>
</body>
</html>