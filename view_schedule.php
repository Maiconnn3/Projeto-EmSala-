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
    // Check if time slot already has an assignment for this day
    if (!isset($schedule_by_day[$day][$time])) {
        $schedule_by_day[$day][$time] = [];
    }
    // Store multiple assignments per slot if they exist (though usually it's one)
    $schedule_by_day[$day][$time][] = $assignment;
}

// Coordenadas dos slots no mapa (AJUSTE ESTAS COORDENADAS CONFORME SEU MAPA)
// Mapeie cada slot_id para suas posições (top, left) em cada planta (1 e 2)
$slot_positions = [
    // Planta 1
    'GTI5' => ['planta1' => ['top' => '52%', 'left' => '10%']],
    'SALA 10' => ['planta1' => ['top' => '52%', 'left' => '10%']], // Ajuste conforme sua planta
    'SALA 09' => ['planta1' => ['top' => '52%', 'left' => '23%']], // Ajuste conforme sua planta
    'SALA 08' => ['planta1' => ['top' => '52%', 'left' => '36%']], // Ajuste conforme sua planta
    'SALA 07' => ['planta1' => ['top' => '52%', 'left' => '49%']], // Ajuste conforme sua planta
    'LABORATÓRIO MAKER' => ['planta1' => ['top' => '52%', 'left' => '62%']], // Ajuste conforme sua planta
    'SALA 02' => ['planta1' => ['top' => '52%', 'left' => '75%']], // Ajuste conforme sua planta
    'SALA 05' => ['planta1' => ['top' => '52%', 'left' => '88%']], // Ajuste conforme sua planta
    'SALA 12' => ['planta1' => ['top' => '75%', 'left' => '10%']], // Ajuste conforme sua planta
    'SALA 11' => ['planta1' => ['top' => '75%', 'left' => '23%']], // Ajuste conforme sua planta
    'LABORATÓRIO QUÍMICA/FÍSICA' => ['planta1' => ['top' => '75%', 'left' => '36%']], // Ajuste conforme sua planta
    'Laboratório 01' => ['planta1' => ['top' => '75%', 'left' => '62%']], // Ajuste conforme sua planta
    'Laboratório 05' => ['planta1' => ['top' => '75%', 'left' => '75%']], // Ajuste conforme sua planta
    'SALA MAKER' => ['planta1' => ['top' => '75%', 'left' => '88%']], // Ajuste conforme sua planta

    // Planta 2
    'GTI4' => ['planta2' => ['top' => '25%', 'left' => '37%']], // Ajuste conforme sua planta
    'GTI6' => ['planta2' => ['top' => '25%', 'left' => '60%']], // Ajuste conforme sua planta
    'SALA 04' => ['planta2' => ['top' => '25%', 'left' => '88%']], // Ajuste conforme sua planta
    'SALA 06' => ['planta2' => ['top' => '25%', 'left' => '75%']], // Ajuste conforme sua planta
    // Adicione mais salas da planta 2 e ajuste as posições
];

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visualização de Ensalamento - FATEC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .schedule-container {
            padding: 20px;
        }
        .filter-section {
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f8fafc;
            border-radius: 5px;
        }
        .map-container {
            position: relative;
            margin: 20px 0;
            overflow: hidden; /* Hide parts of slots that overflow */
        }
        .map-image {
            max-width: 100%;
            height: auto;
        }
        .slot {
            position: absolute;
            width: 80px; /* Adjust size as needed */
            height: 80px; /* Adjust size as needed */
            border: 2px solid #1e293b;
            background-color: rgba(30, 41, 59, 0.8);
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: default;
            font-size: 12px;
            text-align: center;
            padding: 5px;
            transition: all 0.3s ease;
            border-radius: 5px;
            font-weight: bold;
            z-index: 1; /* Ensure slots are above the map image */
        }
        
        .slot-info {
            position: absolute;
            background-color: white;
            border: 1px solid #e2e8f0;
            padding: 10px;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            z-index: 1000; /* Ensure info is above slots */
            display: none;
            min-width: 200px;
            color: #1e293b; /* Cor do texto para o popup */
            top: 100%; /* Posição abaixo do slot */
            left: 50%;
            transform: translateX(-50%); /* Centraliza o popup abaixo do slot */
            margin-top: 5px; /* Espaço entre o slot e o popup */
        }
         .slot:hover .slot-info {
            display: block;
        }
        .day-schedule {
            margin-bottom: 30px;
            border: 1px solid #e2e8f0;
            padding: 15px;
            border-radius: 5px;
            background-color: white; /* Fundo branco para cada dia */
        }
        .day-header {
            background-color: #1e293b;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px; /* Increased margin */
            text-align: center;
        }
        .time-slots {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
            flex-wrap: wrap;
            justify-content: center; /* Centraliza os botões de horário */
        }
        .time-slot {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        .time-slot:hover {
             background-color: #e2e8f0;
        }
        .time-slot.active {
            background-color: #1e293b;
            color: white;
        }
        .map-selector button {
            margin: 0 5px;
        }
        /* Hide images and slots that are not active */
        .map-image:not(.active) {
            display: none;
        }
         .slot:not(.active) {
             display: none;
         }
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
        <h1 class="text-center mb-4">Visualização de Ensalamento</h1>

        <!-- Filtros -->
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

        <!-- Visualização por Dia com Mapa -->
        <?php foreach ($schedule_by_day as $day => $schedule): ?>
            <div class="day-schedule" data-day="<?php echo $day; ?>">
                <div class="day-header">
                    <h4 class="mb-0">
                        <?php 
                            $data = new DateTime($day);
                            echo $data->format('d/m/Y');
                        ?>
                    </h4>
                </div>
                
                <!-- Botões de Horário -->
                <div class="time-slots">
                    <?php
                    $time_slots = ['07:30', '08:20', '09:10', '10:20', '11:10'];
                    foreach ($time_slots as $time):
                    ?>
                        <div class="time-slot" data-time="<?php echo $time; ?>">
                            <?php echo $time; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Seleção de Planta -->
                <div class="map-selector text-center mb-3">
                     <button class="btn btn-secondary btn-sm" data-map="planta1">Planta 1</button>
                     <button class="btn btn-secondary btn-sm" data-map="planta2">Planta 2</button>
                </div>

                <!-- Mapas do Ensalamento -->
                <div class="map-container">
                    <img src="planta.jpg" class="map-image" data-map="planta1" alt="Planta 1">
                    <img src="planta2F.jpg" class="map-image" data-map="planta2" alt="Planta 2">
                    
                    <?php
                    foreach ($time_slots as $time):
                         // Iterate through assignments for this time slot on this day
                         $assignments_at_time = isset($schedule[$time]) ? $schedule[$time] : [];
                         foreach ($assignments_at_time as $assignment):
                            $slot_id = $assignment['slot_id'];
                            // Check if slot_id has defined positions for either map
                            if (isset($slot_positions[$slot_id])):
                                // Generate slot element for Planta 1 if position is defined
                                if (isset($slot_positions[$slot_id]['planta1'])):
                                    $position = $slot_positions[$slot_id]['planta1'];
                    ?>
                                    <div class="slot" 
                                         style="top: <?php echo $position['top']; ?>; left: <?php echo $position['left']; ?>;"
                                         data-time="<?php echo $time; ?>"
                                         data-semestre="<?php echo htmlspecialchars($assignment['semestre']); ?>"
                                         data-professor="<?php echo htmlspecialchars($assignment['professor']); ?>"
                                         data-aula="<?php echo htmlspecialchars($assignment['aula']); ?>"
                                         data-slot-id="<?php echo htmlspecialchars($slot_id); ?>"
                                         data-map="planta1"
                                         >
                                        <?php echo htmlspecialchars($slot_id); ?>
                                        <div class="slot-info">
                                            <strong>Aula:</strong> <?php echo htmlspecialchars($assignment['aula']); ?><br>
                                            <strong>Professor:</strong> <?php echo htmlspecialchars($assignment['professor']); ?><br>
                                            <strong>Horário:</strong> <?php echo $time; ?><br>
                                            <strong>Semestre:</strong> <?php echo htmlspecialchars($assignment['semestre']); ?><br>
                                        </div>
                                    </div>
                    <?php 
                                endif;
                                // Generate slot element for Planta 2 if position is defined
                                if (isset($slot_positions[$slot_id]['planta2'])):
                                    $position = $slot_positions[$slot_id]['planta2'];
                    ?>
                                    <div class="slot" 
                                         style="top: <?php echo $position['top']; ?>; left: <?php echo $position['left']; ?>;"
                                         data-time="<?php echo $time; ?>"
                                         data-semestre="<?php echo htmlspecialchars($assignment['semestre']); ?>"
                                         data-professor="<?php echo htmlspecialchars($assignment['professor']); ?>"
                                         data-aula="<?php echo htmlspecialchars($assignment['aula']); ?>"
                                         data-slot-id="<?php echo htmlspecialchars($slot_id); ?>"
                                         data-map="planta2"
                                         >
                                        <?php echo htmlspecialchars($slot_id); ?>
                                        <div class="slot-info">
                                            <strong>Aula:</strong> <?php echo htmlspecialchars($assignment['aula']); ?><br>
                                            <strong>Professor:</strong> <?php echo htmlspecialchars($assignment['professor']); ?><br>
                                            <strong>Horário:</strong> <?php echo $time; ?><br>
                                            <strong>Semestre:</strong> <?php echo htmlspecialchars($assignment['semestre']); ?><br>
                                        </div>
                                    </div>
                    <?php 
                                endif;
                            endif;
                        endforeach; 
                    endforeach; 
                    ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const allDaySchedules = document.querySelectorAll('.day-schedule');

        // Function to filter schedules (slots and day containers)
        function filterSchedules() {
            const semestreFilter = document.getElementById('filterSemestre').value.toLowerCase();
            const diaFilter = document.getElementById('filterDia').value;
            const horarioFilter = document.getElementById('filterHorario').value;
            const professorFilter = document.getElementById('filterProfessor').value.toLowerCase();

            console.log('Running filterSchedules...');
            console.log(`Filters: Semestre=${semestreFilter}, Dia=${diaFilter}, Horario=${horarioFilter}, Professor=${professorFilter}`);

            allDaySchedules.forEach(daySchedule => {
                const day = daySchedule.dataset.day;
                let dayHasVisibleSlots = false;
                 const activeMapElement = daySchedule.querySelector('.map-selector button.active'); // Get the active map button
                 const activeMap = activeMapElement ? activeMapElement.dataset.map : null; // Get active map data-map value
                 const activeTimeButton = daySchedule.querySelector('.time-slots .time-slot.active'); // Get the active time button
                 const selectedTime = activeTimeButton ? activeTimeButton.dataset.time : null; // Get active time or null

                console.log(`Filtering Day: ${day}, Active Map: ${activeMap}, Selected Time: ${selectedTime}`);

                daySchedule.querySelectorAll('.slot').forEach(slot => {
                    const slotSemestre = slot.dataset.semestre.toLowerCase();
                    const slotTime = slot.dataset.time;
                    const slotProfessor = slot.dataset.professor.toLowerCase();
                    const slotMap = slot.dataset.map;
                    const slotId = slot.dataset.slotId; // Added for logging

                    // Check if the slot belongs to the currently active map *first*
                    const mapMatch = activeMap === null || slotMap === activeMap; // If no active map button, show all map slots initially

                    if (mapMatch) {
                         const semestreMatch = !semestreFilter || slotSemestre === semestreFilter;
                         const diaMatch = !diaFilter || day === diaFilter;
                         const horarioMatch = !horarioFilter || slotTime === horarioFilter;
                         const professorMatch = !professorFilter || slotProfessor.includes(professorFilter);
                         const timeButtonMatch = !selectedTime || slotTime === selectedTime; // Check if slot matches active time button

                         console.log(`  Slot ${slotId} (${slotMap}, ${slotTime}): Semestre Match=${semestreMatch}, Dia Match=${diaMatch}, Horario Match=${horarioMatch}, Professor Match=${professorMatch}, Time Button Match=${timeButtonMatch}`);

                        if (semestreMatch && diaMatch && horarioMatch && professorMatch && timeButtonMatch) {
                            slot.style.display = '';
                            dayHasVisibleSlots = true;
                             console.log(`    Slot ${slotId} SHOWN`);
                        } else {
                            slot.style.display = 'none';
                            console.log(`    Slot ${slotId} HIDDEN`);
                        }
                    } else {
                        slot.style.display = 'none'; // Hide slots from inactive maps
                         console.log(`  Slot ${slotId} HIDDEN (Map Mismatch: ${slotMap} vs ${activeMap})`);
                    }
                });

                 // Mostrar/esconder o contêiner do dia
                if (dayHasVisibleSlots) {
                    daySchedule.style.display = '';
                     console.log(`Day ${day} SHOWN`);
                } else {
                    daySchedule.style.display = 'none';
                     console.log(`Day ${day} HIDDEN`);
                }

                 // If day filter is applied and matches this day, ensure time buttons are reset and all slots for the day (matching other filters) are shown initially on the active map
                 if (diaFilter && day === diaFilter) {
                      daySchedule.querySelectorAll('.time-slots .time-slot').forEach(btn => btn.classList.remove('active'));
                      // Reapply filters without time button selection, only considering the active map
                       daySchedule.querySelectorAll('.slot').forEach(slot => {
                           const slotSemestre = slot.dataset.semestre.toLowerCase();
                           const slotProfessor = slot.dataset.professor.toLowerCase();
                            const slotMap = slot.dataset.map;
                            const slotId = slot.dataset.slotId; // Added for logging

                           const semestreMatch = !semestreFilter || slotSemestre === semestreFilter;
                           const professorMatch = !professorFilter || slotProfessor.includes(professorFilter);
                            const mapMatch = activeMap === null || slotMap === activeMap;

                           if (semestreMatch && professorMatch && mapMatch) {
                                slot.style.display = '';
                                console.log(`    Slot ${slotId} SHOWN (Day Filter)`);
                           } else {
                                slot.style.display = 'none';
                                console.log(`    Slot ${slotId} HIDDEN (Day Filter)`);
                           }
                       });
                 } else if (!diaFilter) { // If no day filter, ensure time buttons are reset for all days
                      daySchedule.querySelectorAll('.time-slots .time-slot').forEach(btn => btn.classList.remove('active'));
                       // Reapply filters without time button selection, only considering the active map
                       daySchedule.querySelectorAll('.slot').forEach(slot => {
                           const slotSemestre = slot.dataset.semestre.toLowerCase();
                           const slotProfessor = slot.dataset.professor.toLowerCase();
                            const slotMap = slot.dataset.map;
                            const slotId = slot.dataset.slotId; // Added for logging

                           const semestreMatch = !semestreFilter || slotSemestre === semestreFilter;
                           const professorMatch = !professorFilter || slotProfessor.includes(professorFilter);
                            const mapMatch = activeMap === null || slotMap === activeMap;

                           if (semestreMatch && professorMatch && mapMatch) {
                                slot.style.display = '';
                                 console.log(`    Slot ${slotId} SHOWN (No Day Filter)`);
                           } else {
                                slot.style.display = 'none';
                                 console.log(`    Slot ${slotId} HIDDEN (No Day Filter)`);
                           }
                       });
                 }

            });
             // When any filter changes, ensure no time slot button is active initially for all day schedules
             // This might be redundant with the logic above, but kept for safety.
             document.querySelectorAll('.time-slots .time-slot').forEach(btn => btn.classList.remove('active'));
        }

        // Adicionar event listeners para os filtros
        document.getElementById('filterSemestre').addEventListener('change', filterSchedules);
        document.getElementById('filterDia').addEventListener('change', filterSchedules);
        document.getElementById('filterHorario').addEventListener('change', function() { // Listen for change on the select dropdown
             const selectedHorario = this.value;
             const dayFilter = document.getElementById('filterDia').value;

             console.log(`Horario dropdown changed to: ${selectedHorario}`);

             allDaySchedules.forEach(daySchedule => {
                 const day = daySchedule.dataset.day;
                 // Only apply time filter if no day filter or it matches the day filter
                 if (!diaFilter || day === dayFilter) {
                      // Update the active state of time slot buttons based on the dropdown
                     daySchedule.querySelectorAll('.time-slots .time-slot').forEach(btn => {
                         if (btn.dataset.time === selectedHorario || selectedHorario === "") {
                              btn.classList.add('active');
                               console.log(`  Day ${day}: Time button ${btn.dataset.time} ACTIVATED via dropdown`);
                         } else {
                              btn.classList.remove('active');
                               console.log(`  Day ${day}: Time button ${btn.dataset.time} DEACTIVATED via dropdown`);
                         }
                     });
                 }
             });
             filterSchedules(); // Re-run main filter function
        });
        document.getElementById('filterProfessor').addEventListener('input', filterSchedules);

        // Adicionar interatividade aos botões de horários
        document.querySelectorAll('.time-slots .time-slot').forEach(button => {
            button.addEventListener('click', function() {
                const selectedTime = this.dataset.time;
                const daySchedule = this.closest('.day-schedule');
                
                console.log(`Time button clicked: ${selectedTime} for day ${daySchedule.dataset.day}`);

                // Remove active class from all time buttons in this day schedule
                daySchedule.querySelectorAll('.time-slots .time-slot').forEach(btn => btn.classList.remove('active'));
                // Add active class to the clicked button
                this.classList.add('active');
                 
                 // Also update the horario dropdown to reflect the button selection
                 document.getElementById('filterHorario').value = selectedTime;

                // Re-run filter schedules to update slot visibility based on the newly active time button
                filterSchedules();
            });
        });

        // Adicionar interatividade aos botões de seleção de planta
        document.querySelectorAll('.map-selector button').forEach(button => {
            button.addEventListener('click', function() {
                const selectedMap = this.dataset.map;
                const daySchedule = this.closest('.day-schedule');

                console.log(`Map button clicked: ${selectedMap} for day ${daySchedule.dataset.day}`);

                // Atualizar botões ativos
                daySchedule.querySelectorAll('.map-selector button').forEach(btn => {
                    btn.classList.remove('active');
                });
                this.classList.add('active');

                // Esconder/mostrar imagens do mapa e slots
                daySchedule.querySelectorAll('.map-image').forEach(img => {
                    if (img.dataset.map === selectedMap) {
                        img.classList.add('active');
                         console.log(`  Day ${daySchedule.dataset.day}: Map image ${img.dataset.map} ACTIVATED`);
                    } else {
                        img.classList.remove('active');
                        console.log(`  Day ${daySchedule.dataset.day}: Map image ${img.dataset.map} DEACTIVATED`);
                    }
                });

                // Re-run filter schedules to update slot visibility based on the newly active map
                filterSchedules();
            });
        });

        // Initial setup on page load
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM fully loaded and parsed');
             allDaySchedules.forEach(daySchedule => {
                 // Set Planta 1 as active initially for each day schedule selector button and image
                 const planta1Button = daySchedule.querySelector('.map-selector button[data-map="planta1"]');
                 if (planta1Button) {
                     planta1Button.classList.add('active');
                      console.log(`Initial setup: Day ${daySchedule.dataset.day} - Planta 1 button ACTIVATED`);
                 }
                 const planta1Image = daySchedule.querySelector('.map-image[data-map="planta1"]');
                  if (planta1Image) {
                     planta1Image.classList.add('active');
                      console.log(`Initial setup: Day ${daySchedule.dataset.day} - Planta 1 image ACTIVATED`);
                 }
                 const planta2Image = daySchedule.querySelector('.map-image[data-map="planta2"]');
                  if (planta2Image) {
                     planta2Image.classList.remove('active');
                      console.log(`Initial setup: Day ${daySchedule.dataset.day} - Planta 2 image DEACTIVATED`);
                 }

                 // Initially show only slots for the active map (Planta 1) and active time (if any)
                 const activeTimeButton = daySchedule.querySelector('.time-slots .time-slot.active');
                 const selectedTime = activeTimeButton ? activeTimeButton.dataset.time : null;

                  console.log(`Initial setup: Day ${daySchedule.dataset.day} - Selected Time (from active button): ${selectedTime}`);

                 daySchedule.querySelectorAll('.slot').forEach(slot => {
                      const slotTime = slot.dataset.time;
                     const slotMap = slot.dataset.map;
                      const slotId = slot.dataset.slotId; // Added for logging

                     const timeMatch = !selectedTime || slotTime === selectedTime;
                     const mapMatch = slotMap === 'planta1'; // Only show planta1 slots initially

                     if (timeMatch && mapMatch) {
                         slot.style.display = '';
                          console.log(`  Initial visibility: Slot ${slotId} SHOWN (${slotMap}, ${slotTime})`);
                     } else {
                         slot.style.display = 'none';
                          console.log(`  Initial visibility: Slot ${slotId} HIDDEN (${slotMap}, ${slotTime})`);
                     }
                 });
             });
             // Run filter schedules after initial map and slot visibility setup
             filterSchedules();
        });

    </script>
</body>
</html> 