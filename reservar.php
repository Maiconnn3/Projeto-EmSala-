<?php
// Database connection parameters
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "ensalamento";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8mb4
$conn->set_charset("utf8mb4");

// Force UTF-8 encoding for MySQL connection
$conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->query("SET CHARACTER SET utf8mb4");

// Set header for UTF-8
header('Content-Type: text/html; charset=UTF-8');

// Buscar todas as alocações do banco de dados
$sql_select = "SELECT slot_id, room_id, professor, aula, horario, dia, semestre FROM assignments ORDER BY dia, horario";
$result = $conn->query($sql_select);

$assignments = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $assignments[] = $row;
    }
}

// Organizar alocações por dia e horário
$schedule_by_day = [];
foreach ($assignments as $assignment) {
    $day = $assignment['dia'];
    $time = $assignment['horario'];
    if (!isset($schedule_by_day[$day])) {
        $schedule_by_day[$day] = [];
    }
    if (!isset($schedule_by_day[$day][$time])) {
        $schedule_by_day[$day][$time] = [];
    }
    $schedule_by_day[$day][$time][] = $assignment;
}

// Coordenadas dos slots no mapa (mesma lógica do view_schedule.php)
$slot_positions = [
    'GTI5' => ['planta1' => ['top' => '52%', 'left' => '10%']],
    'SALA 10' => ['planta1' => ['top' => '52%', 'left' => '10%']],
    'SALA 09' => ['planta1' => ['top' => '52%', 'left' => '23%']],
    'SALA 08' => ['planta1' => ['top' => '52%', 'left' => '36%']],
    'SALA 07' => ['planta1' => ['top' => '52%', 'left' => '49%']],
    'LABORATÓRIO MAKER' => ['planta1' => ['top' => '52%', 'left' => '62%']],
    'SALA 02' => ['planta1' => ['top' => '52%', 'left' => '75%']],
    'SALA 05' => ['planta1' => ['top' => '52%', 'left' => '88%']],
    'SALA 12' => ['planta1' => ['top' => '75%', 'left' => '10%']],
    'SALA 11' => ['planta1' => ['top' => '75%', 'left' => '23%']],
    'LABORATÓRIO QUÍMICA/FÍSICA' => ['planta1' => ['top' => '75%', 'left' => '36%']],
    'Laboratório 01' => ['planta1' => ['top' => '75%', 'left' => '62%']],
    'Laboratório 05' => ['planta1' => ['top' => '75%', 'left' => '75%']],
    'SALA MAKER' => ['planta1' => ['top' => '75%', 'left' => '88%']],
    'GTI4' => ['planta2' => ['top' => '25%', 'left' => '37%']],
    'GTI6' => ['planta2' => ['top' => '25%', 'left' => '60%']],
    'SALA 04' => ['planta2' => ['top' => '25%', 'left' => '88%']],
    'SALA 06' => ['planta2' => ['top' => '25%', 'left' => '75%']],
];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservar Salas - Mapa Interativo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .schedule-container { padding: 20px; }
        .filter-section { margin-bottom: 20px; padding: 15px; background-color: #f8fafc; border-radius: 5px; }
        .map-container { position: relative; margin: 20px 0; overflow: hidden; }
        .map-image { max-width: 100%; height: auto; }
        .slot { position: absolute; width: 80px; height: 80px; border: 2px solid #1e293b; background-color: rgba(30, 41, 59, 0.8); color: white; display: flex; flex-direction: column; align-items: center; justify-content: center; cursor: default; font-size: 12px; text-align: center; padding: 5px; transition: all 0.3s ease; border-radius: 5px; font-weight: bold; z-index: 1; }
        .slot-info { position: absolute; background-color: white; border: 1px solid #e2e8f0; padding: 10px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); z-index: 1000; display: none; min-width: 200px; color: #1e293b; top: 100%; left: 50%; transform: translateX(-50%); margin-top: 5px; }
        .slot:hover .slot-info { display: block; }
        .day-schedule { margin-bottom: 30px; border: 1px solid #e2e8f0; padding: 15px; border-radius: 5px; background-color: white; }
        .day-header { background-color: #1e293b; color: white; padding: 10px; border-radius: 5px; margin-bottom: 15px; text-align: center; }
        .time-slots { display: flex; gap: 10px; margin-bottom: 15px; flex-wrap: wrap; justify-content: center; }
        .time-slot { background-color: #f8fafc; border: 1px solid #e2e8f0; padding: 5px 10px; border-radius: 5px; cursor: pointer; }
        .time-slot:hover { background-color: #e2e8f0; }
        .time-slot.active { background-color: #1e293b; color: white; }
        .map-selector button { margin: 0 5px; }
        .map-image:not(.active) { display: none; }
        .slot:not(.active) { display: none; }
  </style>
</head>
<body class="bg-gray-100">
    <nav class="navbar navbar-expand-lg navbar-dark bg-slate-800">
        <div class="container">
            <a class="navbar-brand" href="#">FATEC São Sebastião</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Área do Gestor</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container schedule-container">
        <h1 class="text-center mb-4">Reservar Salas</h1>

        <div class="filter-section">
            <div class="row">
                <div class="col-md-3">
                    <label for="filterSemestre" class="form-label">Semestre</label>
                    <select class="form-select" id="filterSemestre">
                        <option value="">Todos</option>
                        <option value="quarto">Quarto Semestre</option>
                        <option value="quinto">Quinto Semestre</option>
                        <option value="sexto">Sexto Semestre</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="filterDia" class="form-label">Dia</label>
                    <input type="date" class="form-control" id="filterDia">
                </div>
                <div class="col-md-3">
                    <label for="filterHorario" class="form-label">Horário</label>
                    <select class="form-select" id="filterHorario">
                        <option value="">Todos</option>
                        <option value="07:30">07:30 - 08:20</option>
                        <option value="08:20">08:20 - 09:10</option>
                        <option value="09:10">09:10 - 10:00</option>
                        <option value="10:20">10:20 - 11:10</option>
                        <option value="11:10">11:10 - 12:00</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="filterProfessor" class="form-label">Professor</label>
                    <input type="text" class="form-control" id="filterProfessor" placeholder="Nome do professor">
                </div>
            </div>
        </div>

        <?php foreach ($schedule_by_day as $day => $schedule): ?>
            <div class="day-schedule" data-day="<?php echo $day; ?>">
                <div class="day-header">
                    <h4 class="mb-0"><?php $data = new DateTime($day); echo $data->format('d/m/Y'); ?></h4>
                </div>

                <div class="time-slots">
                    <?php $time_slots = ['07:30', '08:20', '09:10', '10:20', '11:10']; foreach ($time_slots as $time): ?>
                        <div class="time-slot" data-time="<?php echo $time; ?>"><?php echo $time; ?></div>
                    <?php endforeach; ?>
</div>

                <div class="map-selector text-center mb-3">
                    <button class="btn btn-secondary btn-sm" data-map="planta1">Planta 1</button>
                    <button class="btn btn-secondary btn-sm" data-map="planta2">Planta 2</button>
</div>

                <div class="map-container">
                    <img src="planta.jpg" class="map-image" data-map="planta1" alt="Planta 1">
                    <img src="planta2F.jpg" class="map-image" data-map="planta2" alt="Planta 2">

                    <?php foreach ($time_slots as $time):
                        $assignments_at_time = isset($schedule[$time]) ? $schedule[$time] : [];
                        foreach ($assignments_at_time as $assignment):
                            $slot_id = $assignment['slot_id'];
                            if (isset($slot_positions[$slot_id])):
                                if (isset($slot_positions[$slot_id]['planta1'])):
                                    $position = $slot_positions[$slot_id]['planta1']; ?>
                                    <div class="slot" style="top: <?php echo $position['top']; ?>; left: <?php echo $position['left']; ?>;" data-time="<?php echo $time; ?>" data-semestre="<?php echo htmlspecialchars($assignment['semestre']); ?>" data-professor="<?php echo htmlspecialchars($assignment['professor']); ?>" data-aula="<?php echo htmlspecialchars($assignment['aula']); ?>" data-slot-id="<?php echo htmlspecialchars($slot_id); ?>" data-map="planta1">
                                        <?php echo htmlspecialchars($slot_id); ?>
                                        <div class="slot-info">
                                            <strong>Aula:</strong> <?php echo htmlspecialchars($assignment['aula']); ?><br>
                                            <strong>Professor:</strong> <?php echo htmlspecialchars($assignment['professor']); ?><br>
                                            <strong>Horário:</strong> <?php echo $time; ?><br>
                                            <strong>Semestre:</strong> <?php echo htmlspecialchars($assignment['semestre']); ?><br>
                                        </div>
                                    </div>
                                <?php endif; if (isset($slot_positions[$slot_id]['planta2'])):
                                    $position = $slot_positions[$slot_id]['planta2']; ?>
                                    <div class="slot" style="top: <?php echo $position['top']; ?>; left: <?php echo $position['left']; ?>;" data-time="<?php echo $time; ?>" data-semestre="<?php echo htmlspecialchars($assignment['semestre']); ?>" data-professor="<?php echo htmlspecialchars($assignment['professor']); ?>" data-aula="<?php echo htmlspecialchars($assignment['aula']); ?>" data-slot-id="<?php echo htmlspecialchars($slot_id); ?>" data-map="planta2">
                                        <?php echo htmlspecialchars($slot_id); ?>
                                        <div class="slot-info">
                                            <strong>Aula:</strong> <?php echo htmlspecialchars($assignment['aula']); ?><br>
                                            <strong>Professor:</strong> <?php echo htmlspecialchars($assignment['professor']); ?><br>
                                            <strong>Horário:</strong> <?php echo $time; ?><br>
                                            <strong>Semestre:</strong> <?php echo htmlspecialchars($assignment['semestre']); ?><br>
                                        </div>
                                    </div>
                                <?php endif; endif; endforeach; endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
        const allDaySchedules = document.querySelectorAll('.day-schedule');

        function filterSchedules() {
            const semestreFilter = document.getElementById('filterSemestre').value.toLowerCase();
            const diaFilter = document.getElementById('filterDia').value;
            const horarioFilter = document.getElementById('filterHorario').value;
            const professorFilter = document.getElementById('filterProfessor').value.toLowerCase();

            allDaySchedules.forEach(daySchedule => {
                const day = daySchedule.dataset.day;
                let dayHasVisibleSlots = false;
                const activeMapElement = daySchedule.querySelector('.map-selector button.active');
                const activeMap = activeMapElement ? activeMapElement.dataset.map : null;
                const activeTimeButton = daySchedule.querySelector('.time-slots .time-slot.active');
                const selectedTime = activeTimeButton ? activeTimeButton.dataset.time : null;

                daySchedule.querySelectorAll('.slot').forEach(slot => {
                    const slotSemestre = slot.dataset.semestre.toLowerCase();
                    const slotTime = slot.dataset.time;
                    const slotProfessor = slot.dataset.professor.toLowerCase();
                    const slotMap = slot.dataset.map;

                    const mapMatch = activeMap === null || slotMap === activeMap;
                    if (mapMatch) {
                        const semestreMatch = !semestreFilter || slotSemestre === semestreFilter;
                        const diaMatch = !diaFilter || day === diaFilter;
                        const horarioMatch = !horarioFilter || slotTime === horarioFilter;
                        const professorMatch = !professorFilter || slotProfessor.includes(professorFilter);
                        const timeButtonMatch = !selectedTime || slotTime === selectedTime;

                        if (semestreMatch && diaMatch && horarioMatch && professorMatch && timeButtonMatch) {
                            slot.style.display = '';
                            dayHasVisibleSlots = true;
                        } else {
                            slot.style.display = 'none';
                        }
        } else {
                        slot.style.display = 'none';
                    }
                });

                daySchedule.style.display = dayHasVisibleSlots ? '' : 'none';

                if (diaFilter && day === diaFilter) {
                    daySchedule.querySelectorAll('.time-slots .time-slot').forEach(btn => btn.classList.remove('active'));
                    daySchedule.querySelectorAll('.slot').forEach(slot => {
                        const slotSemestre = slot.dataset.semestre.toLowerCase();
                        const slotProfessor = slot.dataset.professor.toLowerCase();
                        const slotMap = slot.dataset.map;
                        const semestreMatch = !semestreFilter || slotSemestre === semestreFilter;
                        const professorMatch = !professorFilter || slotProfessor.includes(professorFilter);
                        const mapMatch = activeMap === null || slotMap === activeMap;
                        slot.style.display = (semestreMatch && professorMatch && mapMatch) ? '' : 'none';
                    });
                } else if (!diaFilter) {
                    daySchedule.querySelectorAll('.time-slots .time-slot').forEach(btn => btn.classList.remove('active'));
                    daySchedule.querySelectorAll('.slot').forEach(slot => {
                        const slotSemestre = slot.dataset.semestre.toLowerCase();
                        const slotProfessor = slot.dataset.professor.toLowerCase();
                        const slotMap = slot.dataset.map;
                        const semestreMatch = !semestreFilter || slotSemestre === semestreFilter;
                        const professorMatch = !professorFilter || slotProfessor.includes(professorFilter);
                        const mapMatch = activeMap === null || slotMap === activeMap;
                        slot.style.display = (semestreMatch && professorMatch && mapMatch) ? '' : 'none';
                    });
                }
            });

            document.querySelectorAll('.time-slots .time-slot').forEach(btn => btn.classList.remove('active'));
        }

        document.getElementById('filterSemestre').addEventListener('change', filterSchedules);
        document.getElementById('filterDia').addEventListener('change', filterSchedules);
        document.getElementById('filterHorario').addEventListener('change', function() {
            const selectedHorario = this.value;
            const dayFilter = document.getElementById('filterDia').value;
            allDaySchedules.forEach(daySchedule => {
                const day = daySchedule.dataset.day;
                if (!diaFilter || day === dayFilter) {
                    daySchedule.querySelectorAll('.time-slots .time-slot').forEach(btn => {
                        if (btn.dataset.time === selectedHorario || selectedHorario === "") {
                            btn.classList.add('active');
      } else {
                            btn.classList.remove('active');
      }
    });
  }
            });
            filterSchedules();
        });
        document.getElementById('filterProfessor').addEventListener('input', filterSchedules);

        document.querySelectorAll('.time-slots .time-slot').forEach(button => {
            button.addEventListener('click', function() {
                const selectedTime = this.dataset.time;
                const daySchedule = this.closest('.day-schedule');
                daySchedule.querySelectorAll('.time-slots .time-slot').forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                document.getElementById('filterHorario').value = selectedTime;
                filterSchedules();
            });
        });

        document.querySelectorAll('.map-selector button').forEach(button => {
            button.addEventListener('click', function() {
                const selectedMap = this.dataset.map;
                const daySchedule = this.closest('.day-schedule');
                daySchedule.querySelectorAll('.map-selector button').forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                daySchedule.querySelectorAll('.map-image').forEach(img => {
                    if (img.dataset.map === selectedMap) {
                        img.classList.add('active');
                    } else {
                        img.classList.remove('active');
                    }
                });
                filterSchedules();
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            allDaySchedules.forEach(daySchedule => {
                const planta1Button = daySchedule.querySelector('.map-selector button[data-map="planta1"]');
                if (planta1Button) { planta1Button.classList.add('active'); }
                const planta1Image = daySchedule.querySelector('.map-image[data-map="planta1"]');
                if (planta1Image) { planta1Image.classList.add('active'); }
                daySchedule.querySelectorAll('.slot').forEach(slot => {
                    const slotTime = slot.dataset.time;
                    const slotMap = slot.dataset.map;
                    const activeTimeButton = daySchedule.querySelector('.time-slots .time-slot.active');
                    const selectedTime = activeTimeButton ? activeTimeButton.dataset.time : null;
                    const timeMatch = !selectedTime || slotTime === selectedTime;
                    const mapMatch = slotMap === 'planta1';
                    slot.style.display = (timeMatch && mapMatch) ? '' : 'none';
                });
            });
            filterSchedules();
        });
</script>
</body>
</html>
