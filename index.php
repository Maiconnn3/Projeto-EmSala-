<?php
// Database connection parameters
$servername = "localhost";
$username = "root"; // Usuário padrão do XAMPP
$password = "";     // Senha padrão do XAMPP (geralmente vazia)
$dbname = "ensalamento"; // Nome do banco de dados que criamos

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

// Funções de verificação de conflitos
function checkRoomConflict($conn, $room_id, $horario, $dia) {
    $conflict_sql = "SELECT slot_id, room_id, professor, aula FROM assignments WHERE room_id = ? AND horario = ? AND dia = ?";
    $stmt = $conn->prepare($conflict_sql);
    if ($stmt === false) {
        throw new Exception("Erro ao preparar verificação de conflito de sala: " . $conn->error);
    }
    $stmt->bind_param("sss", $room_id, $horario, $dia);
    $stmt->execute();
    $result = $stmt->get_result();
    $conflicts = [];
    while ($row = $result->fetch_assoc()) {
        $conflicts[] = $row;
    }
    $stmt->close();
    return $conflicts;
}

function checkClassConflict($conn, $aula, $horario, $dia) {
    $conflict_sql = "SELECT slot_id, room_id, professor FROM assignments WHERE aula = ? AND horario = ? AND dia = ?";
    $stmt = $conn->prepare($conflict_sql);
    if ($stmt === false) {
        throw new Exception("Erro ao preparar verificação de conflito de turma: " . $conn->error);
    }
    $stmt->bind_param("sss", $aula, $horario, $dia);
    $stmt->execute();
    $result = $stmt->get_result();
    $conflicts = [];
    while ($row = $result->fetch_assoc()) {
        $conflicts[] = $row;
    }
    $stmt->close();
    return $conflicts;
}

// --- Conflict Detection ---

// Handle POST requests first
if ($_SERVER["REQUEST_METHOD"] == "POST") {

     // --- Handle Room Edit Request ---
    if (isset($_POST["action"]) && $_POST["action"] == "edit_room") {
        $response = ["success" => false, "message" => ""];

        // Log received POST data
        error_log("Received edit_room POST data: " . print_r($_POST, true));

        // Check database connection status
        if ($conn->connect_error) {
            $response["message"] = "Database connection error: " . $conn->connect_error;
            error_log("Database connection error in edit_room: " . $conn->connect_error);
            echo json_encode($response);
            exit;
        }
        error_log("Database connection is active in edit_room.");

        try {
            // Get the data from POST and trim whitespace
            $slot_id = trim($_POST["slot_id"] ?? "");
            $room_id = trim($_POST["room_id"] ?? "");
            $professor = trim($_POST["professor"] ?? "");
            $aula = trim($_POST["aula"] ?? "");
            $horario = trim($_POST["horario"] ?? "");
            $dia = trim($_POST["dia"] ?? "");
            $semestre = trim($_POST["semestre"] ?? ""); // Include semestre if needed for conflict checks later

            // Validate required fields
            if (empty($slot_id) || empty($room_id) || empty($professor) || empty($aula) || empty($horario) || empty($dia)) {
                throw new Exception("All fields (Slot, Room, Professor, Aula, Horário, Dia) are required.");
            }

            // Check if the assignment already exists for this specific slot and room
            // We need the assignment_id if it exists, for the conflict check below
            $existing_assignment_id = null;
            $check_existing_sql = "SELECT slot_id FROM assignments WHERE slot_id = ? AND room_id = ?";
            $check_existing_stmt = $conn->prepare($check_existing_sql);
            if ($check_existing_stmt === false) {
                 throw new Exception("Prepare failed for check_existing_sql: " . $conn->error);
            }
            $check_existing_stmt->bind_param("ss", $slot_id, $room_id);
            $check_existing_stmt->execute();
            $result_existing = $check_existing_stmt->get_result();

            if ($result_existing->num_rows > 0) {
                $row_existing = $result_existing->fetch_assoc();
                $existing_assignment_id = $row_existing['slot_id'];
            }
            $check_existing_stmt->close();


            // --- Conflict Detection ---
            // Check if this professor is already assigned to another slot at the same time and day
            $conflict_sql = "SELECT slot_id, room_id FROM assignments WHERE professor = ? AND horario = ? AND dia = ?";
            $params = ["sss", $professor, $horario, $dia];

            // If updating an existing assignment, exclude it from the conflict check
            if ($existing_assignment_id !== null) {
                $conflict_sql .= " AND slot_id != ?";
                $params[0] .= "s"; // 's' for string type of slot_id
                $params[] = $existing_assignment_id;
            }

            $conflict_stmt = $conn->prepare($conflict_sql);
            if ($conflict_stmt === false) {
                error_log("Prepare failed for conflict_sql: " . $conn->error);
                throw new Exception("Prepare failed for conflict check: " . $conn->error);
            }

            // Dynamically bind parameters
            $bind_params = [];
            foreach ($params as $key => &$value) {
                 if ($key === 0) { // The first element is the types string
                     $bind_params[] = &$params[0];
                 } else {
                     $bind_params[] = &$value;
                 }
            }
            call_user_func_array([$conflict_stmt, 'bind_param'], $bind_params);

            $conflict_stmt->execute();
            $result_conflict = $conflict_stmt->get_result();

            if ($result_conflict->num_rows > 0) {
                // Conflict detected!
                $conflict_details = $result_conflict->fetch_assoc();
                $conflicting_slot_id = $conflict_details['slot_id'];
                $conflicting_room_id = $conflict_details['room_id'];
                $conflict_stmt->close();
                // Return a specific error message
                $response["message"] = "Conflito detectado! Professor já alocado em {$conflicting_room_id} no slot {$conflicting_slot_id} para este horário e dia.";
                echo json_encode($response);
                error_log("Conflict detected: Professor {$professor} already assigned at {$horario} on {$dia} in Slot: {$conflicting_slot_id}, Room: {$conflicting_room_id}");
                exit; // Stop execution if conflict exists
            }
            $conflict_stmt->close();

            // Check for room conflicts
            $room_conflict_sql = "SELECT slot_id, professor, aula FROM assignments WHERE room_id = ? AND horario = ? AND dia = ?";
            $room_params = ["sss", $room_id, $horario, $dia];
            
            if ($existing_assignment_id !== null) {
                $room_conflict_sql .= " AND slot_id != ?";
                $room_params[0] .= "s";
                $room_params[] = $existing_assignment_id;
            }

            $room_conflict_stmt = $conn->prepare($room_conflict_sql);
            if ($room_conflict_stmt === false) {
                throw new Exception("Erro ao verificar conflito de sala: " . $conn->error);
            }

            $room_bind_params = [];
            foreach ($room_params as $key => &$value) {
                if ($key === 0) {
                    $room_bind_params[] = &$room_params[0];
                } else {
                    $room_bind_params[] = &$value;
                }
            }
            call_user_func_array([$room_conflict_stmt, 'bind_param'], $room_bind_params);

            $room_conflict_stmt->execute();
            $room_result = $room_conflict_stmt->get_result();

            if ($room_result->num_rows > 0) {
                $room_conflict = $room_result->fetch_assoc();
                $room_conflict_stmt->close();
                $response["message"] = "Conflito detectado! Sala {$room_id} já está ocupada no horário {$horario} do dia {$dia} pelo professor {$room_conflict['professor']}.";
                echo json_encode($response);
                exit;
            }
            $room_conflict_stmt->close();

            // Check for class conflicts
            $class_conflict_sql = "SELECT slot_id, room_id, professor FROM assignments WHERE aula = ? AND horario = ? AND dia = ?";
            $class_params = ["sss", $aula, $horario, $dia];
            
            if ($existing_assignment_id !== null) {
                $class_conflict_sql .= " AND slot_id != ?";
                $class_params[0] .= "s";
                $class_params[] = $existing_assignment_id;
            }

            $class_conflict_stmt = $conn->prepare($class_conflict_sql);
            if ($class_conflict_stmt === false) {
                throw new Exception("Erro ao verificar conflito de turma: " . $conn->error);
            }

            $class_bind_params = [];
            foreach ($class_params as $key => &$value) {
                if ($key === 0) {
                    $class_bind_params[] = &$class_params[0];
                } else {
                    $class_bind_params[] = &$value;
                }
            }
            call_user_func_array([$class_conflict_stmt, 'bind_param'], $class_bind_params);

            $class_conflict_stmt->execute();
            $class_result = $class_conflict_stmt->get_result();

            if ($class_result->num_rows > 0) {
                $class_conflict = $class_result->fetch_assoc();
                $class_conflict_stmt->close();
                $response["message"] = "Conflito detectado! Turma {$aula} já está alocada no horário {$horario} do dia {$dia} na sala {$class_conflict['room_id']}.";
                echo json_encode($response);
                exit;
            }
            $class_conflict_stmt->close();
            // --- End Conflict Detection ---


            // If we reached here, no conflict was detected, proceed with save (UPDATE or INSERT)
            if ($existing_assignment_id !== null) {
                // Update existing record
                $sql = "UPDATE assignments
SET professor = ?, aula = ?, horario = ?, dia = ?, semestre = ?
WHERE slot_id = ? AND room_id = ?";
                $stmt = $conn->prepare($sql);
                if ($stmt === false) {
                    error_log("Prepare failed for UPDATE query: " . $conn->error);
                    throw new Exception("Prepare failed for UPDATE: " . $conn->error);
                }
                $stmt->bind_param("sssssss", $professor, $aula, $horario, $dia, $semestre, $slot_id, $room_id);
            } else {
                // Insert new record
                $sql = "INSERT INTO assignments (slot_id, room_id, professor, aula, horario, dia, semestre) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                 if ($stmt === false) {
                    error_log("Prepare failed for INSERT query: " . $conn->error);
                    throw new Exception("Prepare failed for INSERT: " . $conn->error);
                }
                $stmt->bind_param("sssssss", $slot_id, $room_id, $professor, $aula, $horario, $dia, $semestre);
            }

            if ($stmt->execute()) {
                $response["success"] = true;
                $response["message"] = "Room assignment saved successfully.";
            } else {
                error_log("Execute failed: " . $stmt->error);
                throw new Exception("Error saving room assignment: " . $stmt->error);
            }

            $stmt->close();
        } catch (Exception $e) {
            $response["message"] = "Error: " . $e->getMessage();
            error_log("Exception in edit_room: " . $e->getMessage());
        }

        echo json_encode($response);
        exit;
    }

    // --- Handle Save Request ---
    elseif (isset($_POST["assignments"])) {
        $assignments_json = $_POST["assignments"];
        $assignments = json_decode($assignments_json, true);

        if ($assignments !== null) {
            // Start a transaction for atomicity
            $conn->begin_transaction();

            try {
                // 1. Clear existing assignments
                $sql_delete = "DELETE FROM assignments";
                if ($conn->query($sql_delete) !== TRUE) {
                    throw new Exception("Error deleting old records: " . $conn->error);
                }

                // 2. Insert new assignments
                $sql_insert = "INSERT INTO assignments (slot_id, room_id, professor, aula, horario, dia) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql_insert);
                $stmt->bind_param("ssssss", $slot_id, $room_id, $professor, $aula, $horario, $dia);

                foreach ($assignments as $slot_id => $salas_in_slot) {
                    // Handle the 'painelSalas' entry separately if needed, or just skip it for now
                    // For simplicity, we'll only save rooms that are in actual slots for now.
                    if ($slot_id === 'painelSalas' || !is_array($salas_in_slot)) continue;

                    foreach ($salas_in_slot as $sala_data) {
                        $room_id = $sala_data['id'];
                        $professor = $sala_data['professor'];
                        $aula = $sala_data['aula'];
                        $horario = $sala_data['horario'];
                        $dia = $sala_data['dia']; // YYYY-MM-DD format

                        if (!$stmt->execute()) {
                            throw new Exception("Error inserting record for slot {$slot_id}, room {$room_id}: " . $stmt->error);
                        }
                    }
                }

                // Commit the transaction
                $conn->commit();
                echo json_encode(["success" => true, "message" => "Assignments saved successfully."]);

            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollback();
                echo json_encode(["success" => false, "message" => "Error saving assignments: " . $e->getMessage()]);
            }

            $stmt->close();

        } else {
            echo json_encode(["success" => false, "message" => "Invalid JSON data."]);
        }

        // The $conn connection will be closed later in the script, or you can close it here if preferred
        // $conn->close();
        exit;
    }

    // --- Handle Delete Room Request ---
    elseif (isset($_POST["action"]) && $_POST["action"] == "delete_room") {
        $response = ["success" => false, "message" => ""];
        error_log("Received delete_room POST data: " . print_r($_POST, true));
        if ($conn->connect_error) {
            $response["message"] = "Database connection error: " . $conn->connect_error;
            error_log("Database connection error in delete_room: " . $conn->connect_error);
            echo json_encode($response);
            exit;
        }
        error_log("Database connection is active in delete_room.");
        try {
            $slot_id = $_POST["slot_id"] ?? "";
            $room_id = $_POST["room_id"] ?? "";
            if (empty($slot_id) || empty($room_id)) {
                throw new Exception("Slot ID and Room ID are required for deletion.");
            }
            $sql = "DELETE FROM assignments WHERE slot_id = ? AND room_id = ?";
            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                error_log("Prepare failed for DELETE query: " . $conn->error);
                throw new Exception("Prepare failed for deletion: " . $conn->error);
            }
            $stmt->bind_param("ss", $slot_id, $room_id);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $response["success"] = true;
                    $response["message"] = "Room assignment deleted successfully.";
                } else {
                    $response["success"] = true;
                    $response["message"] = "No matching assignment found to delete, or already deleted.";
                }
            } else {
                error_log("Execute failed for DELETE: " . $stmt->error);
                throw new Exception("Error executing deletion: " . $stmt->error);
            }
            $stmt->close();
        } catch (Exception $e) {
            $response["message"] = "Error during deletion: " . $e->getMessage();
            error_log("Exception in delete_room: " . $e->getMessage());
        }
        echo json_encode($response);
        exit;
    }

    // --- Handle Duplicate Room Request ---
    elseif (isset($_POST["action"]) && $_POST["action"] == "duplicate_room") {
        $response = ["success" => false, "message" => ""];
        error_log("Received duplicate_room POST data: " . print_r($_POST, true));
        
        if ($conn->connect_error) {
            $response["message"] = "Database connection error: " . $conn->connect_error;
            error_log("Database connection error in duplicate_room: " . $conn->connect_error);
            echo json_encode($response);
            exit;
        }
        
        try {
            // Get the data from POST
            $slot_id = trim($_POST["slot_id"] ?? "");
            $room_id = trim($_POST["room_id"] ?? "");
            $professor = trim($_POST["professor"] ?? "");
            $aula = trim($_POST["aula"] ?? "");
            $horario = trim($_POST["horario"] ?? "");
            $dia = trim($_POST["dia"] ?? "");
            $semestre = trim($_POST["semestre"] ?? "");

            // Validate required fields
            if (empty($slot_id) || empty($room_id) || empty($horario) || empty($dia)) {
                throw new Exception("Slot ID, Room ID, Horário, and Dia are required for duplication.");
            }

            // (Conflito removido temporariamente)

            // Insert the new assignment
            $sql = "INSERT INTO assignments (slot_id, room_id, professor, aula, horario, dia, semestre) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                error_log("Prepare failed for INSERT query: " . $conn->error);
                throw new Exception("Prepare failed for duplication: " . $conn->error);
            }
            $stmt->bind_param("sssssss", $slot_id, $room_id, $professor, $aula, $horario, $dia, $semestre);
            
            if ($stmt->execute()) {
                $response["success"] = true;
                $response["message"] = "Room assignment duplicated successfully for {$dia}.";
            } else {
                error_log("Execute failed for INSERT: " . $stmt->error);
                throw new Exception("Error executing duplication: " . $stmt->error);
            }
            $stmt->close();
            
        } catch (Exception $e) {
            $response["message"] = "Error during duplication: " . $e->getMessage();
            error_log("Exception in duplicate_room: " . $e->getMessage());
        }
        echo json_encode($response);
        exit;
    }

}

// --- Handle Load Request (when the page loads) ---
// This part will be executed when the page is initially requested (GET method)
else {
    error_log(">>> Debug GET: Iniciando carregamento de alocações."); // <-- Adicione esta linha
    $saved_assignments = [];
    
    // Contar o número total de slots no mapa
    $sql_slots = "SELECT COUNT(DISTINCT slot_id) as total_slots FROM slots";
    $result_slots = $conn->query($sql_slots);
    $total_slots = 0;
    
    if ($result_slots && $result_slots->num_rows > 0) {
        $row = $result_slots->fetch_assoc();
        $total_slots = $row['total_slots'];
    }
    
    // Agora vamos pegar as alocações
   $sql_assignments = "SELECT slot_id, room_id, professor, aula, horario, dia, semestre FROM assignments";
$result = $conn->query($sql_assignments);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $slot_id = $row['slot_id'];
        if (!empty($row['room_id'])) { // Só adiciona se room_id não for vazio
            $saved_assignments[$slot_id][] = [
                'room_id' => $row['room_id'],
                'professor' => $row['professor'],
                'aula' => $row['aula'],
                'horario' => $row['horario'],
                'dia' => $row['dia'],
                'semestre' => $row['semestre']
            ];
        }
    }
}

    // Sistema de seleção dinâmica de turmas - não precisa mais de turmas fixas
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            const painelSalas = document.getElementById('painelSalas');
            // Painel agora é populado dinamicamente pelo sistema de seleção
            // Só depois, distribua as salas para os slots
            for (const slotId in savedAssignments) {
                const slot = document.getElementById(slotId);
                const salasNoSlot = savedAssignments[slotId];
                if (slot && Array.isArray(salasNoSlot) && salasNoSlot.length > 0) {
                    salasNoSlot.forEach((dados, idx) => {
                        if (!dados.room_id) return;
                        // Cria um novo elemento para cada alocação, mesmo que seja a mesma sala
                        const sala = document.createElement('div');
                        sala.className = 'drag-sala rounded-md shadow-sm';
                        sala.draggable = true;
                        // Garante um id único para cada alocação (ex: GTI4-0, GTI4-1, etc)
                        sala.id = dados.room_id + '-' + slotId + '-' + idx;
                        sala.textContent = dados.room_id + ' SEMESTRE';
                        sala.setAttribute('data-professor', dados.professor || '');
                        sala.setAttribute('data-aula', dados.aula || '');
                        sala.setAttribute('data-horario', dados.horario || '');
                        sala.setAttribute('data-dia', dados.dia || '');
                        sala.setAttribute('data-semestre', dados.semestre || '');
                        slot.appendChild(sala);
                        if (typeof atualizarPopoverSala === 'function') {
                            atualizarPopoverSala(sala);
                        }
                    });
                }
            }
        });
    </script>";

    // Função para salvar a alocação no banco de dados
   if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"]) && $_POST["action"] == "save_assignment") {
    $response = ["success" => false, "message" => ""];
    try {
        $slot_id = $_POST["slot_id"];
        $room_id = $_POST["room_id"];
        $professor = $_POST["professor"] ?? '';
        $aula = $_POST["aula"] ?? '';
        $horario = $_POST["horario"] ?? '';
        $dia = $_POST["dia"] ?? '';
        $semestre = $_POST["semestre"] ?? '';

        // Verificar conflitos antes de salvar
        $conflict_sql = "SELECT COUNT(*) as count FROM assignments 
                        WHERE slot_id = ? AND horario = ? AND dia = ? AND id != (
                            SELECT id FROM assignments WHERE slot_id = ? AND room_id = ? LIMIT 1
                        )";
        $conflict_stmt = $conn->prepare($conflict_sql);
        $conflict_stmt->bind_param("sssss", $slot_id, $horario, $dia, $slot_id, $room_id);
        $conflict_stmt->execute();
        $conflict_result = $conflict_stmt->get_result();
        $conflict_data = $conflict_result->fetch_assoc();
        $conflict_stmt->close();

        if ($conflict_data['count'] > 0) {
            $response["success"] = false;
            $response["message"] = "⚠️ CONFLITO DETECTADO! Já existe uma turma alocada no mesmo horário ({$horario}) e dia ({$dia}) nesta sala. Não é possível alocar duas turmas no mesmo horário.";
            echo json_encode($response);
            exit;
        }

        // Verificar interstício (professor não pode dar primeira aula do dia seguinte se deu última aula do dia anterior)
        if (verificarIntersticioBackend($conn, $professor, $horario, $dia)) {
            $response["success"] = false;
            $response["message"] = "⚠️ VIOLAÇÃO DE INTERSTÍCIO! O professor {$professor} não pode dar a primeira aula do dia ({$horario}) pois deu a última aula do dia anterior. Respeite o período de interstício entre aulas.";
            echo json_encode($response);
            exit;
        }

        // Remove qualquer alocação existente para este slot e sala
        $delete_sql = "DELETE FROM assignments WHERE slot_id = ? AND room_id = ?";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("ss", $slot_id, $room_id);
        $delete_stmt->execute();

        // Insere a nova alocação com todos os campos
        $sql = "INSERT INTO assignments (slot_id, room_id, professor, aula, horario, dia, semestre) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssss", $slot_id, $room_id, $professor, $aula, $horario, $dia, $semestre);

        if ($stmt->execute()) {
            $response["success"] = true;
            $response["message"] = "✅ Alocação salva com sucesso!";
        } else {
            throw new Exception("Erro ao salvar alocação: " . $stmt->error);
        }
        $stmt->close();
    } catch (Exception $e) {
        $response["message"] = "Erro: " . $e->getMessage();
    }
    echo json_encode($response);
    exit;
}

// Endpoint para verificar interstício via AJAX
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"]) && $_POST["action"] == "check_interstice") {
    $response = ["has_interstice" => false];
    try {
        $professor = $_POST["professor"] ?? '';
        $dia = $_POST["dia"] ?? '';
        
        if ($professor && $dia) {
            $response["has_interstice"] = verificarIntersticioBackend($conn, $professor, '', $dia);
        }
    } catch (Exception $e) {
        $response["error"] = $e->getMessage();
    }
    echo json_encode($response);
    exit;
}

    // Função para verificar interstício no backend
    function verificarIntersticioBackend($conn, $professor, $horario, $dia) {
        // Definir horários de primeira e última aula por turno
        $horariosPrimeiraAula = ['07:00-08:50', '08:00-09:40', '19:00-20:40'];
        $horariosUltimaAula = ['10:50-12:30', '09:50-11:30', '20:50-22:30'];
        
        // Verificar se é primeira aula do dia
        if (!in_array($horario, $horariosPrimeiraAula)) {
            return false; // Não é primeira aula, não há problema de interstício
        }
        
        // Calcular data anterior
        $dataAtual = new DateTime($dia);
        $dataAnterior = clone $dataAtual;
        $dataAnterior->modify('-1 day');
        $dataAnteriorStr = $dataAnterior->format('Y-m-d');
        
        // Verificar se o professor deu última aula do dia anterior
        $intersticio_sql = "SELECT COUNT(*) as count FROM assignments 
                          WHERE professor = ? AND dia = ? AND horario IN ('" . implode("','", $horariosUltimaAula) . "')";
        $intersticio_stmt = $conn->prepare($intersticio_sql);
        $intersticio_stmt->bind_param("ss", $professor, $dataAnteriorStr);
        $intersticio_stmt->execute();
        $intersticio_result = $intersticio_stmt->get_result();
        $intersticio_data = $intersticio_result->fetch_assoc();
        $intersticio_stmt->close();
        
        return $intersticio_data['count'] > 0;
    }

    // The $conn connection will be closed later in the script, or you can close it here if preferred
    // $conn->close();

}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" />
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <title>Reservas de Salas</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            overflow-x: hidden;
            font-family: 'Roboto', sans-serif;
        }

        .user-info img {
            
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
                width: 75%; /* Adjusting width for mobile */
                max-width: 300px; /* Add a max-width */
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
                 /* Ajustar margem para a nova largura da sidebar */
                 margin-left: 75%; /* Should match sidebar width */
            }

            .content-right-visible {
                 /* Ajustar margem para a nova largura da sidebar */
                 margin-right: 75%; /* Should match sidebar width */
            }

            .content-both-visible {
                /* Reconsidering this behavior for mobile UX */
                /* Maybe prevent opening both or close one automatically */
                /* For now, let's keep it as is, but note it's an area for potential improvement */
                 opacity: 0;
                 pointer-events: none;
            }

        /* Estilos para indicar conflitos */
        .drag-sala.conflict {
            background-color: #ff6b6b !important;
            border: 2px solid #e74c3c !important;
            color: white !important;
            animation: pulse-conflict 1s infinite;
        }

        .slot.conflict-zone {
            background-color: #ffe6e6 !important;
            border: 2px dashed #e74c3c !important;
        }

        @keyframes pulse-conflict {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .conflict-warning {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            font-weight: bold;
        }

        /* Estilos para violação de interstício */
        .drag-sala.interstice-violation {
            background-color: #ff8c42 !important;
            border: 2px solid #ff6b35 !important;
            color: white !important;
            animation: pulse-interstice 1.5s infinite;
        }

        .slot.interstice-zone {
            background-color: #fff0e6 !important;
            border: 2px dashed #ff6b35 !important;
        }

        @keyframes pulse-interstice {
            0% { transform: scale(1); }
            50% { transform: scale(1.08); }
            100% { transform: scale(1); }
        }

        .interstice-warning {
            background-color: #fff0e6;
            border: 1px solid #ff8c42;
            color: #cc5500;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            font-weight: bold;
        }


            /* Add styles for the top bar on mobile */
            .logo-top {
                padding: 10px; /* Adjust padding */
            }

            .logo-top .logo {
                height: 60px; /* Reduce logo size */
            }

             /* Adjustments for modal sizes on small screens */
            .modal-dialog {
                 width: 95% !important;
                 max-width: 95% !important;
                 margin: 10px auto !important;
            }

             /* Ensure map image in modal scales */
            #modalMapa .mapa-img {
                 max-width: 100% !important;
                 height: auto !important;
             }

            /* Adjust styles for drag-sala elements and slots on mobile if needed */
            /* The current relative positioning should work, but sizing might need review */
        }

        /* New rule: Style for drag-sala when inside a slot */
        .slot .drag-sala {
            width: 100%; /* Take full width of the slot (minus slot padding) */
            height: 100%; /* Take full height of the slot (minus slot padding) */
            padding: 0; /* Remove padding to fit */
            margin: 0; /* Remove margin */
            font-size: 10px; /* Reduce font size to help fit */
            text-align: center; /* Center text */
            display: flex; /* Use flexbox to center content */
            flex-direction: column; /* Stack content vertically */
            align-items: center; /* Center content horizontally */
            justify-content: center; /* Center content vertically */
            box-sizing: border-box; /* Include border and padding in the element's total width and height */
            overflow: hidden; /* Hide any overflowing text */
            white-space: normal; /* Allow text to wrap */
            word-break: break-word; /* Break long words if necessary */
        }

        .schedule-container {
            padding: 15px;
        }

        .schedule-folder {
            margin-bottom: 15px;
        }

        .folder-header {
            background-color: #475569; /* slate-700 */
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
            background-color: #1e293b; /* slate-800 */
        }

        .folder-header img {
            width: 20px;
            height: 20px;
            transition: transform 0.3s ease;
        }

        .folder-header.active img {
            transform: rotate(90deg);
        }
         /* Opcional: mudar cor de fundo quando ativo */
        .folder-header.active {
             background-color: #1e293b; /* Ou uma cor de destaque diferente */
        }


        .folder-content {
            background-color: #f8fafc; /* slate-50 */
            border-radius: 0 0 5px 5px;
            overflow: hidden;
            max-height: 0;
            transition: max-height 0.3s ease-out;
        }

        .folder-content.active {
            max-height: 500px; /* Pode precisar ajustar este valor */
            transition: max-height 0.3s ease-in;
        }

        .time-slot {
            padding: 10px 15px;
            border-bottom: 1px solid #e2e8f0; /* slate-200, softer border */
            display: flex;
            align-items: center;
            color: #334155; /* slate-700 for text */
        }

        .time-slot:last-child {
            border-bottom: none;
        }

        .time-slot img {
            width: 16px;
            height: 16px;
            margin-right: 10px;
        }

        .drag-salas-container {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            justify-content: center;
        }
        .drag-sala {
            background: #1e293b; /* Dark background, similar to sidebar left */
            color: #f8fafc; /* Light text */
            padding: 10px 20px;
            border-radius: 6px;
            cursor: grab;
            font-weight: bold;
            user-select: none;
            /* border: 1px solid #cbd5e1; /* Removed subtle border */ */
            box-shadow: 1px 1px 3px rgba(0,0,0,0.2); /* Slightly darker shadow */
            transition: background 0.2s, box-shadow 0.2s;
        }
        .drag-sala.dragging {
            opacity: 0.7;
            box-shadow: 2px 2px 5px rgba(0,0,0,0.3); /* Slightly darker shadow when dragging */
        }
        .mapa-dragdrop-container {
            position: relative;
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        .mapa-img {
            width: 100%;
            max-width: 600px;
            display: block;
        }
        .slot {
            position: absolute;
            width: 80px;
            height: 80px;
            border: 1px solid #ccc; /* Changed from dashed to solid, lighter color */
            border-radius: 8px;
            background: rgba(255,255,255,0.8); /* Slightly less transparent background */
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            font-weight: bold;
            color: #4A5568;
            transition: background 0.2s, border 0.2s, box-shadow 0.2s; /* Add box-shadow to transition */
            padding: 4px;
            gap: 4px;
            box-shadow: 1px 1px 3px rgba(0,0,0,0.1); /* Added subtle shadow */
        }
        /* Esconde slots da Planta 1 por padrão */
        /* .slot[data-mapa="planta"] { display: none; } */
        .slot.over {
            background: #e0f2fe; /* Light blue background on hover */
            border-color: #3b82f6; /* Blue border on hover */
            box-shadow: 1px 1px 5px rgba(59, 130, 246, 0.3); /* More prominent shadow on hover */
        }
        .popover {
            z-index: 2000 !important;
            display: block !important;
            opacity: 1 !important;
            pointer-events: auto !important;
        }
        .popover .popover-body {
            color: #212529 !important;
        }

        .sidebar-section-title {
            /* Existing Tailwind classes already handle font size, weight, text-align, and margin-bottom */
            border-bottom: 1px solid #cbd5e1; /* Add a subtle bottom border */
            padding-bottom: 8px; /* Add some padding below the text before the border */
            margin-bottom: 15px; /* Increase margin below the title to separate from the first folder */
        }
    </style>
</head>
<body>
    <div class="logo-top">
        <img src="Emsala_logo.png" alt="Logo Emsala" class="logo" />
        <div class="controls-container">
            <img src="Em_icos_ex1.png" alt="Expandir barra lateral" class="toggle-btn" id="toggle-sidebar-left" />
            <img src="Em_icos_ex2.png" alt="Mostrar lista de horários" class="toggle-btn" id="toggle-sidebar-right" />
            <div class="admin-button">
                <a href="admin.php" class="flex items-center shadow-sm" style="background: #10b981; color: white; padding: 8px 12px; border-radius: 6px; text-decoration: none; margin-right: 10px;">
                    <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20" style="margin-right: 6px;">
                        <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Administração</span>
                </a>
            </div>
            <div class="logout-button">
                <a href="login.php" class="flex items-center shadow-sm">
                    <img src="Em_icos_out.png" alt="Ícone sair" />
                    Sair
                </a>
            </div>
        </div>
    </div>

    <div class="main-container">
        <div id="sidebar-left" class="sidebar sidebar-left bg-slate-800">
            <div class="user-info text-center p-4">
                <img src="Professor1.jpg" alt="Foto do usuário" />
                <p><strong>Nome:</strong> Fabio Lippi</p>
                <p><strong>Status:</strong> Coordenador De Curso</p>
                <p><strong>Unidade:</strong> FATEC São Sebastião</p>
                <p><strong>Curso:</strong> Gestão em T.I</p>
                <p><strong>Turno:</strong> Noturno</p>
                <p><strong>Semestre:</strong> 5º</p>
            </div>
        </div>

        <div id="content" class="content bg-white p-4">
            <!-- Mapa principal apenas para abrir o modal -->
            <div class="image-container flex flex-col items-center mb-6">
                
            
                <img src="planta2F.jpg" class="img-fluid" alt="Planta 1" id="abrirModalMapa" style="cursor: zoom-in; max-width: 1100px; height:300px" />
            </div>
            

            

            <!-- Modal do mapa com drag and drop -->
            <div class="modal fade" id="modalMapa" tabindex="-1" role="dialog" aria-labelledby="modalMapaLabel" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 1200px; margin: auto;">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title" id="modalMapaLabel">Mapa de Salas (Zoom)</h5>
                    <button type="button" class="btn btn-info btn-sm ml-2 rounded-md shadow-sm" id="btnVerTabelaSalas">Ver Tabela de Salas</button>
                    <!-- Botões para selecionar o mapa -->
                    <div class="ml-auto">
                      <button type="button" class="btn btn-secondary btn-sm rounded-md shadow-sm" id="btnMapaPlanta">Planta 1</button>
                      <button type="button" class="btn btn-primary btn-sm rounded-md shadow-sm" id="btnMapaPlanta2F">Planta 2</button>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                      <span aria-hidden="true">&times;</span>
                    </button>
                  </div>
                  <div class="modal-body" style="padding: 0;">
                    <!-- Contadores de salas estilizados -->
                    <div class="flex justify-between items-center mb-4">
                      <div id="contadorDisponiveis" class="rounded-lg px-4 py-2 flex items-center bg-green-100 text-green-800 shadow font-bold text-lg">
                        <svg class="mr-2" width="20" height="20" fill="currentColor" viewBox="0 0 20 20"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm-1-4l5-5-1.41-1.42L9 11.17l-1.59-1.59L6 11l3 3z"/></svg>
                        Turmas: <span class="ml-1" id="numDisponiveis">0</span>
                      </div>
                      <div id="contadorOcupadas" class="rounded-lg px-4 py-2 flex items-center bg-red-100 text-red-800 shadow font-bold text-lg">
                        <svg class="mr-2" width="20" height="20" fill="currentColor" viewBox="0 0 20 20"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.54-9.54l-1.08-1.08L10 8.92 7.54 6.46 6.46 7.54 8.92 10l-2.46 2.46 1.08 1.08L10 11.08l2.46 2.46 1.08-1.08L11.08 10l2.46-2.46z"/></svg>
                        Salas ocupadas: <span class="ml-1" id="numOcupadas">0</span>
                      </div>
                    </div>
                    <!-- Sistema de Seleção de Turmas -->
                    <div class="course-selection-container" style="padding: 20px; background: #f8f9fa; border-radius: 8px; margin-bottom: 20px;">
                        <h6 class="mb-3">Selecionar Turma</h6>
                        
                        <!-- Seleção de Curso -->
                        <div class="form-group mb-3">
                            <label for="cursoSelect" class="form-label">Curso:</label>
                            <select id="cursoSelect" class="form-control">
                                <option value="">-- Selecione um curso --</option>
                                <option value="AMS">AMS</option>
                                <option value="GTI">Gestão de TI</option>
                                <option value="ADS">ADS</option>
                                <option value="MARKETING">Marketing</option>
                                <option value="LOGÍSTICA">Logística</option>
                                <option value="GESTÃO EMPRESARIAL">Gestão Empresarial</option>
                            </select>
                        </div>
                        
                        <!-- Seleção de Semestre -->
                        <div class="form-group mb-3" id="semestreGroup" style="display: none;">
                            <label for="semestreSelect" class="form-label">Semestre:</label>
                            <select id="semestreSelect" class="form-control">
                                <option value="">-- Selecione um semestre --</option>
                            </select>
                        </div>
                        
                        <!-- Botões para gerenciar turmas -->
                        <div class="d-flex gap-2">
                            <button id="adicionarTurmaBtn" class="btn btn-primary btn-sm" disabled>
                                <i class="fas fa-plus"></i> Adicionar Turma
                            </button>
                            <button id="limparTurmasBtn" class="btn btn-warning btn-sm">
                                <i class="fas fa-trash"></i> Limpar Turmas
                            </button>
                        </div>
                    </div>
                    
                    <!-- Painel de Turmas Adicionadas -->
                    <div class="drag-salas-container" id="painelSalas" style="padding: 20px 0 10px 0; min-height: 60px; border: 2px dashed #bbb; background: #f8f8f8; border-radius: 8px;">
                        <!-- Turmas serão adicionadas aqui dinamicamente -->
                    </div>
                    <!-- Mapa com slots -->
                    <div class="mapa-dragdrop-container" style="max-width: 100%; min-height: 80vh; justify-content: flex-start;">
                        <img src="planta2F.jpg" class="mapa-img" alt="Planta 1" style="max-width: 100%; height: auto; display: block; margin: 0 auto;" />
                        <!-- Slots para Planta 2 (planta2F.jpg) -->
                        <div class="slot" id="Sala 10" data-mapa="planta2F" style="top: 130px; left: 25px;"></div>
                        <div class="slot" id="Sala 9" data-mapa="planta2F" style="top: 130px; left: 155px;"></div>
                        <div class="slot" id="Sala 8" data-mapa="planta2F" style="top: 130px; left: 283px;"></div>
                        <div class="slot" id="Sala 7" data-mapa="planta2F" style="top: 130px; left: 413px;"></div>
                        <div class="slot" id="Lab Maker" data-mapa="planta2F" style="top: 130px; left: 543px;"></div>
                        <div class="slot" id="Sala 2" data-mapa="planta2F" style="top: 130px; left: 670px;"></div>
                        <div class="slot" id="Sala 5" data-mapa="planta2F" style="top: 130px; left: 800px;"></div>
                        <div class="slot" id="Sala 4" data-mapa="planta2F" style="top: 130px; left: 930px;"></div>
                        <div class="slot" id="Sala 6" data-mapa="planta2F" style="top: 130px; left: 1057px;"></div>
                        <div class="slot" id="Sala 12" data-mapa="planta2F" style="bottom: 30px; left: 30px;"></div>
                        <div class="slot" id="Sala 11" data-mapa="planta2F" style="bottom: 30px; left: 160px;"></div>
                        <div class="slot" id="Lab Quimica/Fisica" data-mapa="planta2F" style="bottom: 30px; left: 325px;"></div>
                        <div class="slot" id="Lab Informatica" data-mapa="planta2F" style="bottom: 30px; left: 470px;"></div>
                        <div class="slot" id="Lab 01" data-mapa="planta2F" style="bottom: 30px; left: 650px;"></div>
                        <div class="slot" id="Lab 01" data-mapa="planta2F" style="bottom: 30px; left: 797px;"></div>
                        <div class="slot" id="Lab 01" data-mapa="planta2F" style="bottom: 30px; left: 1057px;"></div>




                         <!-- Slots de exemplo para Planta 1 (planta.jpg) -->
                        <div class="slot" id="slot-planta-ex1" data-mapa="planta" style="bottom: 35px; left: 123px;"></div>
                        <div class="slot" id="slot-planta-ex2" data-mapa="planta" style="bottom: 35px; left: 823px;"></div>
                        <div class="slot" id="slot-planta-ex2" data-mapa="planta" style="bottom: 35px; left: 909px;"></div>
                        <div class="slot" id="slot-planta-ex2" data-mapa="planta" style="bottom: 300px; left: 845px;"></div>


                        
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <!-- Fim do modal -->
           

        <div id="sidebar-right" class="sidebar sidebar-right bg-slate-100">
            <h3 class="text-lg font-semibold mb-2 text-center sidebar-section-title">Horários</h3>
            <div class="schedule-container p-4">
                
                <!-- Seção: AMS -->
                <div class="schedule-folder">
                    <div class="folder-header" onclick="toggleFolder(this)">
                        <span>AMS</span>
                        <img src="Em_icos_ex2.png" alt="Expandir" />
                    </div>
                    <div class="folder-content">
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>07:00 - 08:50</span>
                        </div>
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>08:50 - 10:50</span>
                        </div>
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>10:50 - 12:30</span>
                        </div>
                    </div>
                </div>

                <!-- Seção: GTI -->
                <div class="schedule-folder">
                    <div class="folder-header" onclick="toggleFolder(this)">
                        <span>GTI</span>
                        <img src="Em_icos_ex2.png" alt="Expandir" />
                    </div>
                    <div class="folder-content">
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>08:00 - 09:40</span>
                        </div>
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>09:50 - 11:30</span>
                        </div>
                    </div>
                </div>

                <!-- Seção: ADS -->
                <div class="schedule-folder">
                    <div class="folder-header" onclick="toggleFolder(this)">
                        <span>ADS</span>
                        <img src="Em_icos_ex2.png" alt="Expandir" />
                    </div>
                    <div class="folder-content">
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>19:00 - 20:40</span>
                        </div>
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>20:50 - 22:30</span>
                        </div>
                    </div>
                </div>

                <!-- Seção: Marketing -->
                <div class="schedule-folder">
                    <div class="folder-header" onclick="toggleFolder(this)">
                        <span>Marketing</span>
                        <img src="Em_icos_ex2.png" alt="Expandir" />
                    </div>
                    <div class="folder-content">
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>19:00 - 20:40</span>
                        </div>
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>20:50 - 22:30</span>
                        </div>
                    </div>
                </div>

                <!-- Seção: Logística -->
                <div class="schedule-folder">
                    <div class="folder-header" onclick="toggleFolder(this)">
                        <span>Logística</span>
                        <img src="Em_icos_ex2.png" alt="Expandir" />
                    </div>
                    <div class="folder-content">
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>19:00 - 20:40</span>
                        </div>
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>20:50 - 22:30</span>
                        </div>
                    </div>
                </div>

                <!-- Seção: Gestão Empresarial -->
                <div class="schedule-folder">
                    <div class="folder-header" onclick="toggleFolder(this)">
                        <span>Gestão Empresarial</span>
                        <img src="Em_icos_ex2.png" alt="Expandir" />
                    </div>
                    <div class="folder-content">
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>19:00 - 20:40</span>
                        </div>
                        <div class="time-slot">
                            <img src="Em_icos_ex2.png" alt="Horário" />
                            <span>20:50 - 22:30</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de edição de sala -->
    <div class="modal fade" id="modalEditarSala" tabindex="-1" role="dialog" aria-labelledby="modalEditarSalaLabel" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <form id="formEditarSala">
            <div class="modal-header">
              <h5 class="modal-title" id="modalEditarSalaLabel">Editar Sala</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <!-- 1. SEMESTRE -->
              <div class="form-group">
                <label>Semestre</label>
                <select class="form-control rounded-md shadow-sm" name="semestre" required>
                    <option value="">-- Selecione um semestre --</option>
                    <option value="primeiro">1º Semestre</option>
                    <option value="segundo">2º Semestre</option>
                    <option value="terceiro">3º Semestre</option>
                    <option value="quarto">4º Semestre</option>
                    <option value="quinto">5º Semestre</option>
                    <option value="sexto">6º Semestre</option>
                </select>
              </div>
              
              <!-- 2. AULA -->
              <div class="form-group" id="form-group-aulas" style="display: none;">
                  <label>Aulas</label>
                  <select class="form-control rounded-md shadow-sm" name="aula">
                      <option value="">-- Selecione uma aula --</option>
                      <!-- Opções de aulas serão carregadas aqui ou definidas estaticamente por enquanto -->
                      <option value="POO">Programação Orientada a Objetos</option>
                      <option value="BD">Banco de Dados</option>
                      <option value="REDES">Redes de Computadores</option>
                  </select>
              </div>
              
              <!-- 3. PROFESSOR (READONLY) -->
              <div class="form-group">
                <label>Professor</label>
                <input type="text" class="form-control rounded-md shadow-sm" name="professor" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
              </div>
              
              <!-- 4. DIA -->
              <div class="form-group">
                <label>Dia</label>
                <input type="date" class="form-control rounded-md shadow-sm" name="dia" required min="<?php echo date('Y-m-d'); ?>">
              </div>
              
              <!-- 5. HORÁRIO -->
              <div class="form-group">
                <label>Horário</label>
                <select class="form-control rounded-md shadow-sm" name="horario" required id="horarioSelect">
                    <option value="">-- Selecione um horário --</option>
                    <!-- Horários serão carregados dinamicamente baseado no curso -->
                </select>
              </div>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-success rounded-md shadow-sm">Salvar</button>
              <button type="button" class="btn btn-info rounded-md shadow-sm" id="btnDuplicarDias">Duplicar para outros dias</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal da tabela de salas -->

    
    <div class="modal fade" id="modalTabelaSalas" tabindex="-1" role="dialog" aria-labelledby="modalTabelaSalasLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalTabelaSalasLabel">Turmas nos Slots</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <div class="table-responsive">
              <div class="row mb-2">
  <div class="col">
    <select id="filtroSala" class="form-control">
      <option value="">Sala (todas)</option>
    </select>
  </div>
  <div class="col">
    <select id="filtroTurma" class="form-control">
      <option value="">Turma (todas)</option>
    </select>
  </div>
  <div class="col">
    <select id="filtroProfessor" class="form-control">
      <option value="">Professor (todos)</option>
    </select>
  </div>
  <div class="col">
    <select id="filtroAula" class="form-control">
      <option value="">Aula (todas)</option>
    </select>
  </div>
  <div class="col">
    <select id="filtroHorario" class="form-control">
      <option value="">Horário (todos)</option>
    </select>
  </div>
  <div class="col">
    <select id="filtroDia" class="form-control">
      <option value="">Dia (todos)</option>
    </select>
  </div>
</div>

            <table class="table table-bordered table-striped" id="tabelaSalasSlots">
                <thead>
                  <tr>
                    <th>Sala</th>
                    <th>Turma</th>
                    <th>Professor</th>
                    <th>Aula</th>
                    <th>Horário</th>
                    <th>Dia</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal para visualizar e editar múltiplas salas em um slot -->
    <div class="modal fade" id="modalSalasSlot" tabindex="-1" role="dialog" aria-labelledby="modalSalasSlotLabel" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalSalasSlotLabel">Salas neste Slot</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body" id="conteudoSalasSlot"></div>
        </div>
      </div>
    </div>

    <!-- Modal para duplicar turma em outros dias -->
    <div class="modal fade" id="modalDuplicarDias" tabindex="-1" role="dialog" aria-labelledby="modalDuplicarDiasLabel" aria-hidden="true">
      <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalDuplicarDiasLabel">Duplicar Turma para Outros Dias</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <div class="row mb-3">
              <div class="col-md-6">
                <label><strong>Turma:</strong> <span id="turmaDuplicar"></span></label>
              </div>
              <div class="col-md-6">
                <label><strong>Semestre:</strong> <span id="semestreDuplicar"></span></label>
              </div>
            </div>
            <div class="row mb-3">
              <div class="col-md-6">
                <label><strong>Horário:</strong> <span id="horarioDuplicar"></span></label>
              </div>
              <div class="col-md-6">
                <label><strong>Sala:</strong> <span id="salaDuplicar"></span></label>
              </div>
            </div>
            
            <div class="form-group">
              <label><strong>Selecione o período para duplicar:</strong></label>
              <div class="row">
                <div class="col-md-6">
                  <label for="dataInicioDuplicar">Data de início:</label>
                  <input type="date" class="form-control" id="dataInicioDuplicar" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="col-md-6">
                  <label for="dataFimDuplicar">Data de fim:</label>
                  <input type="date" class="form-control" id="dataFimDuplicar" required min="<?php echo date('Y-m-d'); ?>">
                </div>
              </div>
            </div>
            
            <div class="form-group">
              <label><strong>Selecione os dias da semana:</strong></label>
              <div class="row">
                <div class="col-md-12">
                  <div class="btn-group-toggle" data-toggle="buttons">
                    <label class="btn btn-outline-primary btn-sm mr-2 mb-2">
                      <input type="checkbox" id="segunda" value="segunda" autocomplete="off"> Seg
                    </label>
                    <label class="btn btn-outline-primary btn-sm mr-2 mb-2">
                      <input type="checkbox" id="terca" value="terca" autocomplete="off"> Ter
                    </label>
                    <label class="btn btn-outline-primary btn-sm mr-2 mb-2">
                      <input type="checkbox" id="quarta" value="quarta" autocomplete="off"> Qua
                    </label>
                    <label class="btn btn-outline-primary btn-sm mr-2 mb-2">
                      <input type="checkbox" id="quinta" value="quinta" autocomplete="off"> Qui
                    </label>
                    <label class="btn btn-outline-primary btn-sm mr-2 mb-2">
                      <input type="checkbox" id="sexta" value="sexta" autocomplete="off"> Sex
                    </label>
                  </div>
                </div>
              </div>
            </div>
            
            <div class="alert alert-info">
              <strong>Dica:</strong> Selecione o período desejado e os dias da semana. O sistema gerará automaticamente todas as datas correspondentes.
            </div>
            
            <div id="previewAlocacoes" style="display: none;">
              <div class="card">
                <div class="card-header bg-primary text-white">
                  <h6 class="mb-0"><i class="fas fa-calendar-check"></i> Prévia das Alocações</h6>
                </div>
                <div class="card-body">
                  <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle" id="tabelaPreviewAlocacoes">
                      <thead class="thead-light">
                        <tr>
                          <th width="15%">Data</th>
                          <th width="15%">Dia</th>
                          <th width="20%">Aula</th>
                          <th width="25%">Professor</th>
                          <th width="15%">Horário</th>
                          <th width="10%">Ações</th>
                        </tr>
                      </thead>
                      <tbody></tbody>
                    </table>
                  </div>
                  <div class="mt-3">
                    <small class="text-muted">
                      <i class="fas fa-info-circle"></i> 
                      Total de alocações: <span id="totalAlocacoes">0</span>
                    </small>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
            <button type="button" class="btn btn-primary" id="btnGerarPreview">Gerar Prévia</button>
            <button type="button" class="btn btn-success" id="btnConfirmarDuplicacao" style="display: none;">Confirmar Duplicação</button>
          </div>
        </div>
      </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        // Pass saved assignments from PHP to JavaScript
        const savedAssignments = <?php echo json_encode($saved_assignments); ?>;
        console.log("Saved assignments loaded:", savedAssignments);

        let sidebarLeftVisible = false;
        let sidebarRightVisible = false;

        // Objeto para mapear professores e suas aulas
        const professorAulas = {
            "andré": ["Matemática", "Física", "Cálculo I"],
            "marcio": ["História", "Geografia", "Sociologia"],
            // Adicione outros professores e suas aulas aqui
        };

        // Nova estrutura de dados: Semestre -> Disciplinas -> Professor
        const semestreDisciplinas = {
            // ADS 1º Período = 1º Semestre
            "primeiro": [
                { disciplina: "Introdução ao Desenvolvimento de Sistemas", professor: "Márcio" },
                { disciplina: "Algoritmos e Lógica de Programação", professor: "André" },
                { disciplina: "Arquitetura e Organização de Computadores", professor: "Adriano" },
                { disciplina: "Inteligência Emocional e Autoconhecimento", professor: "Fernanda" },
                { disciplina: "Inglês I", professor: "Camilli" },
                { disciplina: "Matemática Discreta", professor: "Diana" },
                { disciplina: "Projeto Integrador", professor: "Márcio" }
            ],
            // ADS 2º Período = 2º Semestre
            "segundo": [
                { disciplina: "Sistemas de Informação", professor: "Ruggero" },
                { disciplina: "POO", professor: "André" },
                { disciplina: "Estatística Aplicada", professor: "Diana" },
                { disciplina: "Engenharia de Software I", professor: "Douglas" },
                { disciplina: "Ética e Responsabilidade Profissional", professor: "Tati" },
                { disciplina: "Inglês II", professor: "Alciene" },
                { disciplina: "Projeto Integrador II", professor: "Wilson" }
            ],
            // ADS 3º Período = 3º Semestre
            "terceiro": [
                { disciplina: "Estruturas de Dados", professor: "André" },
                { disciplina: "Banco de Dados", professor: "Ruggero" },
                { disciplina: "Programação Web", professor: "Márcio" },
                { disciplina: "Inglês III", professor: "Alciene" },
                { disciplina: "Interação Humano Computador", professor: "Marcelo" },
                { disciplina: "Engenharia de Software II", professor: "Douglas" },
                { disciplina: "Projeto Integrador III", professor: "Wilson" }
            ],
            // ADS 4º Período = 4º Semestre
            "quarto": [
                { disciplina: "Sistemas Operacionais", professor: "PSS" },
                { disciplina: "Laboratório de Banco de Dados", professor: "Ruggero" },
                { disciplina: "Programação para Dispositivos Móveis I", professor: "Márcio" },
                { disciplina: "Inglês IV", professor: "Camilli" },
                { disciplina: "Desenvolvimento de Sistemas", professor: "PSS" },
                { disciplina: "Gestão de Equipes", professor: "Fernanda" },
                { disciplina: "Engenharia de Software III", professor: "PSS" },
                { disciplina: "Metodologia da Pesquisa Cientifico tecnológica", professor: "Beto" },
                { disciplina: "Projeto Integrador IV", professor: "Márcio" }
            ],
            // GTI 5º Período = 5º Semestre
            "quinto": [
                { disciplina: "Inglês V", professor: "Priscila" },
                { disciplina: "Planejamento e Gestão Estratégica", professor: "Patricia" },
                { disciplina: "Gestão de Projetos", professor: "Wilson" },
                { disciplina: "Sistemas Integrados de Gestão", professor: "Wilson" },
                { disciplina: "Gestão da Ti", professor: "SILVIO" },
                { disciplina: "Projetos de TI I", professor: "Fábio" },
                { disciplina: "Sistemas Integrados de Informação", professor: "Wilson" }
            ],
            // GTI 6º Período = 6º Semestre
            "sexto": [
                { disciplina: "Negócios Eletrônicas", professor: "Douglas" },
                { disciplina: "Inglês VI", professor: "Priscila" },
                { disciplina: "Projetos de TI II", professor: "Fábio" },
                { disciplina: "Inteligência de Negócios", professor: "Márcio" },
                { disciplina: "Tópicos Avançados em Ti", professor: "Ruggero" },
                { disciplina: "Gestão Económica", professor: "PSS" },
                { disciplina: "Legislação Aplicada à Ti", professor: "Eduardo" },
                { disciplina: "Projetos de Tecnologia da Informação", professor: "Fábio" }
            ],
            // MARKETING 1º Semestre (usando chave "primeiro")
            "marketing_primeiro": [
                { disciplina: "Administração Geral", professor: "PSS" },
                { disciplina: "Empreendedorismo e Inovação", professor: "C. Nunes" },
                { disciplina: "Comunicação e Expressão", professor: "Soraya" },
                { disciplina: "Inglês I", professor: "Camili" },
                { disciplina: "Fundamentos de Matemática Elementar", professor: "Diana" },
                { disciplina: "Princípios de Marketing", professor: "Thiago" },
                { disciplina: "Projeto Interdisciplinar (PI)", professor: "Mascarenhas" }
            ],
            // MARKETING 2º Semestre (usando chave "segundo")
            "marketing_segundo": [
                { disciplina: "Estatística", professor: "Diana" },
                { disciplina: "Inglês II", professor: "Alciene" },
                { disciplina: "Fundamentos de Comunicação Empresarial", professor: "Soraya" },
                { disciplina: "Inteligência de Mercado e Pesquisa de Marketing", professor: "Kitahara" },
                { disciplina: "Economia", professor: "Tcharla" },
                { disciplina: "Consumo e Comportamento", professor: "Carla" },
                { disciplina: "Projeto Interdisciplinar (PI)", professor: "Marcelo" }
            ],
            // MARKETING 3º Semestre (usando chave "terceiro")
            "marketing_terceiro": [
                { disciplina: "Liderança e Motivação", professor: "PSS" },
                { disciplina: "Finanças Aplicadas ao Marketing", professor: "PSS" },
                { disciplina: "Legislação Aplicada ao Marketing", professor: "Eduardo" },
                { disciplina: "Marketing de Relacionamento", professor: "Camila" },
                { disciplina: "Sociedade e Cultura", professor: "Tatiana" },
                { disciplina: "Inglês III", professor: "Alciene" },
                { disciplina: "Projeto Interdisciplinar (PI)", professor: "Tatiana" }
            ],
            // MARKETING 4º Semestre (usando chave "quarto")
            "marketing_quarto": [
                { disciplina: "Ética e Responsabilidade Socioambiental", professor: "Patricia" },
                { disciplina: "Gestão de Projetos", professor: "Beto" },
                { disciplina: "Publicidade e Propaganda", professor: "Camila" },
                { disciplina: "Inglês IV", professor: "Alciene" },
                { disciplina: "Gerenciamento de Marcas, Produtos e Serviços", professor: "Patricia" },
                { disciplina: "Promoção e Comunicação Visual", professor: "PSS" },
                { disciplina: "Projeto Interdisciplinar (PI IV)", professor: "Não especificado" }
            ],
            // LOGÍSTICA 5º Semestre (usando chave "quinto")
            "logistica_quinto": [
                { disciplina: "Inglês para Logística V", professor: "PSS" },
                { disciplina: "Terminais Especializados", professor: "Orlando" },
                { disciplina: "Simulação em Logística", professor: "Orlando" },
                { disciplina: "Movimentação e Armazenagem", professor: "PSS" },
                { disciplina: "Gestão da Cadeia de Suprimentos", professor: "Wagner" },
                { disciplina: "Custos e Tarifas Logísticas", professor: "Heculano" },
                { disciplina: "Projeto Interdisciplinar (PI V)", professor: "WAGNER" }
            ],
            // LOGÍSTICA 6º Semestre (usando chave "sexto")
            "logistica_sexto": [
                { disciplina: "Disciplina não especificada", professor: "Lourival" },
                { disciplina: "Atividade Offshore", professor: "Lourival" },
                { disciplina: "Terminais/Cais", professor: "Carlos Silva" },
                { disciplina: "Disciplina não especificada", professor: "Carlos Silva" },
                { disciplina: "Disciplina não especificada", professor: "Patrizia" },
                { disciplina: "Comércio Internacional/Exterior", professor: "Camile" }
            ],
            // GESTÃO EMPRESARIAL 1º Semestre (usando chave "gestao_primeiro")
            "gestao_primeiro": [
                { disciplina: "Comportamento Organizacional", professor: "Marcelo" },
                { disciplina: "Administração Geral", professor: "Adriano" },
                { disciplina: "Informática Aplicada à Gestão", professor: "Douglas" },
                { disciplina: "Sociedade, Tecnologia e Inovação", professor: "Carlos Nunes" },
                { disciplina: "Sociologia das Organizações", professor: "Tatiana" },
                { disciplina: "Matemática", professor: "Diana" },
                { disciplina: "Inglês I", professor: "Alciene" },
                { disciplina: "Comunicação e Expressão", professor: "Soraya" },
                { disciplina: "Economia", professor: "Acyr" },
                { disciplina: "Projeto Interdisciplinar (PI)", professor: "Douglas" }
            ],
            // GESTÃO EMPRESARIAL 2º Semestre (usando chave "gestao_segundo")
            "gestao_segundo": [
                { disciplina: "Métodos para produção do conhecimento", professor: "Tatiana" },
                { disciplina: "Gestão Ambiental", professor: "Tatiana" },
                { disciplina: "Inglês II", professor: "Alciene" },
                { disciplina: "Estatística Aplicada a Gestão", professor: "Kitahara" },
                { disciplina: "Contabilidade", professor: "Carlos de Oliveira" },
                { disciplina: "Projeto Interdisciplinar (PI II)", professor: "Adriano" }
            ],
            // GESTÃO EMPRESARIAL 3º Semestre (usando chave "gestao_terceiro")
            "gestao_terceiro": [
                { disciplina: "Matemática Financeira", professor: "Acyr" },
                { disciplina: "Inglês III", professor: "PSS" },
                { disciplina: "Organização, Sistemas e Métodos", professor: "Acyr" },
                { disciplina: "Sistemas de Informação", professor: "Márcio" },
                { disciplina: "Gestão de Marketing", professor: "Ricardo" },
                { disciplina: "Gestão de Pessoas", professor: "Adriano" },
                { disciplina: "Projeto Interdisciplinar (PI)", professor: "Acyr" }
            ],
            // GESTÃO EMPRESARIAL 4º Semestre (usando chave "gestao_quarto")
            "gestao_quarto": [
                { disciplina: "Inglês IV", professor: "Alciene" },
                { disciplina: "Comunicação Empresarial Geral", professor: "Soraya" },
                { disciplina: "Direito Empresarial", professor: "Eduardo" },
                { disciplina: "Logística", professor: "Acyr" },
                { disciplina: "Gestão Financeira", professor: "Acyr" },
                { disciplina: "Planejamento de Marketing", professor: "Ricardo" },
                { disciplina: "Projeto Interdisciplinar (PI IV)", professor: "Ricardo" }
            ],
            // GESTÃO EMPRESARIAL 5º Semestre (usando chave "gestao_quinto")
            "gestao_quinto": [
                { disciplina: "Projeto de Trabalho em Graduação", professor: "Soraya" },
                { disciplina: "Espanhol I", professor: "Camili" },
                { disciplina: "Gestão de Projetos Empresariais", professor: "PSS" },
                { disciplina: "Análise de Investimentos", professor: "Carlos de Oliveira" },
                { disciplina: "Fundamentos da Gestão da Qualidade", professor: "Beto" },
                { disciplina: "Inglês V", professor: "Alciene" },
                { disciplina: "Gestão da Produção", professor: "PSS" },
                { disciplina: "Projeto Interdisciplinar (PI V)", professor: "Mascarenhas" }
            ],
            // GESTÃO EMPRESARIAL 6º Semestre (usando chave "gestao_sexto")
            "gestao_sexto": [
                { disciplina: "Espanhol II", professor: "Camill" },
                { disciplina: "Inglês VI", professor: "Alciene" },
                { disciplina: "Desenvolvimento de Negócios", professor: "Ricardo" },
                { disciplina: "Planejamento e Gestão Estratégica", professor: "Ricardo" },
                { disciplina: "Sistemas Integrados de Gestão", professor: "PSS" },
                { disciplina: "Negócios Internacionais", professor: "Kitahara" },
                { disciplina: "Projeto Interdisciplinar (PI VI)", professor: "Ricardo" }
            ]
        };

        // --- Function Definitions ---

        // Dados dos cursos e semestres
        const cursosSemestres = {
            'AMS': ['LOG A.M.S. (2º Ano)', 'PG A.M.S. (1º Ano A)', 'PG A.M.S. (1º Ano B)', 'PG A.M.S. (2º Ano A)'],
            'GTI': ['GTI 6º Semestre', 'GTI 5º Semestre'],
            'ADS': ['ADS 1º Semestre', 'ADS 2º Semestre', 'ADS 3º Semestre', 'ADS 4º Semestre', 'ADS 5º Semestre'],
            'MARKETING': ['Marketing 1º Semestre', 'Marketing 2º Semestre', 'Marketing 3º Semestre', 'Marketing 4º Semestre'],
            'LOGÍSTICA': ['Logística 5º Semestre', 'Logística 6º Semestre'],
            'GESTÃO EMPRESARIAL': ['Gestão Empresarial 1º Semestre', 'Gestão Empresarial 2º Semestre', 'Gestão Empresarial 3º Semestre', 'Gestão Empresarial 4º Semestre', 'Gestão Empresarial 5º Semestre', 'Gestão Empresarial 6º Semestre']
        };

        // Dados dos horários por curso
        const horariosPorCurso = {
            'ADS': [
                { value: '19:00-20:40', text: '19h às 20:40' },
                { value: '20:50-22:30', text: '20:50 às 22:30' }
            ],
            'GTI': [
                { value: '08:00-09:40', text: '08h às 9:40' },
                { value: '09:50-11:30', text: '09:50 às 11:30' }
            ],
            'AMS': [
                { value: '07:00-08:50', text: '07h às 8:50' },
                { value: '08:50-10:50', text: '08:50 às 10:50' },
                { value: '10:50-12:30', text: '10:50 às 12:30' }
            ],
            'MARKETING': [
                { value: '19:00-20:40', text: '19h às 20:40' },
                { value: '20:50-22:30', text: '20:50 às 22:30' }
            ],
            'LOGÍSTICA': [
                { value: '19:00-20:40', text: '19h às 20:40' },
                { value: '20:50-22:30', text: '20:50 às 22:30' }
            ],
            'GESTÃO EMPRESARIAL': [
                { value: '19:00-20:40', text: '19h às 20:40' },
                { value: '20:50-22:30', text: '20:50 às 22:30' }
            ]
        };

        // Função para popular semestres baseado no curso selecionado
        function popularSemestres(curso) {
            const semestreSelect = document.getElementById('semestreSelect');
            const semestreGroup = document.getElementById('semestreGroup');
            const adicionarBtn = document.getElementById('adicionarTurmaBtn');
            
            // Limpar opções atuais
            semestreSelect.innerHTML = '<option value="">-- Selecione um semestre --</option>';
            
            if (curso && cursosSemestres[curso]) {
                // Mostrar grupo de semestre
                semestreGroup.style.display = 'block';
                
                // Popular opções de semestre
                cursosSemestres[curso].forEach(semestre => {
                    const option = document.createElement('option');
                    option.value = semestre;
                    option.textContent = semestre;
                    semestreSelect.appendChild(option);
                });
            } else {
                // Esconder grupo de semestre
                semestreGroup.style.display = 'none';
                adicionarBtn.disabled = true;
            }
        }

        // Função para adicionar turma ao painel
        function adicionarTurmaAoPainel() {
            const curso = document.getElementById('cursoSelect').value;
            const semestre = document.getElementById('semestreSelect').value;
            
            if (!curso || !semestre) {
                alert('Por favor, selecione um curso e um semestre.');
                return;
            }
            
            // Criar ID único para a turma
            const timestamp = Date.now();
            const turmaId = `${curso}_${semestre.replace(/\s+/g, '_')}_${timestamp}`;
            
            // Criar elemento da turma
            const turmaElement = document.createElement('div');
            turmaElement.className = 'drag-sala rounded-md shadow-sm';
            turmaElement.draggable = true;
            turmaElement.id = turmaId;
            turmaElement.textContent = semestre;
            
            // Adicionar ao painel
            const painelSalas = document.getElementById('painelSalas');
            painelSalas.appendChild(turmaElement);
            
            // Adicionar event listeners
            adicionarEventListenersDragSala(turmaElement);
            
            // Atualizar contadores
            atualizarContadoresSalas();
            
            console.log('Turma adicionada:', turmaId, 'Texto:', semestre);
        }

        // Função para limpar todas as turmas do painel
        function limparTurmas() {
            if (confirm('Tem certeza que deseja remover todas as turmas do painel?')) {
                const painelSalas = document.getElementById('painelSalas');
                painelSalas.innerHTML = '';
                
                // Atualizar contadores
                atualizarContadoresSalas();
                
                console.log('Todas as turmas foram removidas do painel');
            }
        }

        // Função para criar nova instância de turma no painel
        function criarNovaInstanciaTurma(salaId, texto) {
            // Extrair informações do ID (formato: CURSO_SEMESTRE_timestamp)
            const parts = salaId.split('_');
            const curso = parts[0];
            const semestre = parts.slice(1, -1).join('_'); // Pega tudo entre o curso e o timestamp
            
            // Criar um novo elemento div para a turma
            const novaSala = document.createElement('div');
            novaSala.className = 'drag-sala rounded-md shadow-sm';
            novaSala.draggable = true;
            novaSala.textContent = texto;
            
            // Gerar um ID único para a nova instância
            const timestamp = Date.now();
            const novoId = `${curso}_${semestre}_${timestamp}`;
            novaSala.id = novoId;
            
            // Adicionar ao painel de salas
            const painelSalas = document.getElementById('painelSalas');
            painelSalas.appendChild(novaSala);
            
            // Adicionar event listeners para drag and drop
            adicionarEventListenersDragSala(novaSala);
            
            console.log('Nova instância criada:', novoId, 'para turma:', texto);
        }

        // Função para adicionar event listeners de drag and drop a uma sala
        function adicionarEventListenersDragSala(sala) {
            sala.addEventListener('dragstart', (e) => {
                salaArrastando = sala;
                slotOrigem = sala.parentElement.classList.contains('slot') ? sala.parentElement : null;
                sala.classList.add('dragging');
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', sala.id);
            });
            
            sala.addEventListener('dragend', () => {
                salaArrastando = null;
                sala.classList.remove('dragging');
            });
        }

        // Função para popular o dropdown de Aulas baseado no Semestre selecionado
        function popularAulasPorSemestre(semestreSelecionado, aulaSalva = '') {
            console.log('Dentro de popularAulasPorSemestre. Semestre:', semestreSelecionado, 'Aula Salva:', aulaSalva);
            const selectAula = $('#formEditarSala select[name=aula]');
            selectAula.empty(); // Limpa as opções atuais
            selectAula.append('<option value="">-- Selecione uma aula --</option>'); // Adiciona a opção padrão

            // Determinar o curso baseado na turma sendo editada
            const curso = determinarCursoDaTurma(salaEditando ? salaEditando.textContent : '');
            console.log('Curso detectado para aulas:', curso);
            
            // Obter as disciplinas corretas baseado no curso e semestre
            const disciplinasDoSemestre = obterDisciplinasPorCursoESemestre(curso, semestreSelecionado);
            console.log('Disciplinas encontradas para o semestre:', disciplinasDoSemestre);

            if (disciplinasDoSemestre) {
                disciplinasDoSemestre.forEach(item => {
                    // Use o nome da disciplina como valor e texto
                    selectAula.append($('<option>').val(item.disciplina).text(item.disciplina));
                });
                 $('#form-group-aulas').slideDown(); // Mostra o campo de aulas
                 if (aulaSalva) {
                     console.log('Tentando pré-selecionar a aula salva:', aulaSalva);
                     selectAula.val(aulaSalva); // Pré-seleciona a aula salva
                 }
            } else {
                 $('#form-group-aulas').slideUp(); // Esconde o campo de aulas
                 selectAula.val(''); // Garante que nenhuma opção de aula fique selecionada
                 console.log('Nenhuma disciplina encontrada para o semestre, escondendo campo.');
            }
            // Limpa o professor quando o semestre muda
            $('#formEditarSala input[name=professor]').val(''); // Limpa o campo readonly
        }

        // Função para determinar o curso baseado na turma
        function determinarCursoDaTurma(textoTurma) {
            if (textoTurma.includes('Marketing')) return 'MARKETING';
            if (textoTurma.includes('Logística')) return 'LOGÍSTICA';
            if (textoTurma.includes('Gestão Empresarial')) return 'GESTÃO EMPRESARIAL';
            if (textoTurma.includes('ADS')) return 'ADS';
            if (textoTurma.includes('GTI')) return 'GTI';
            if (textoTurma.includes('A.M.S.')) return 'AMS';
            return '';
        }

        // Função para obter as disciplinas corretas baseado no curso e semestre
        function obterDisciplinasPorCursoESemestre(curso, semestre) {
            if (curso === 'MARKETING') {
                if (semestre === 'primeiro') return semestreDisciplinas['marketing_primeiro'];
                if (semestre === 'segundo') return semestreDisciplinas['marketing_segundo'];
                if (semestre === 'terceiro') return semestreDisciplinas['marketing_terceiro'];
                if (semestre === 'quarto') return semestreDisciplinas['marketing_quarto'];
            }
            if (curso === 'LOGÍSTICA') {
                if (semestre === 'quinto') return semestreDisciplinas['logistica_quinto'];
                if (semestre === 'sexto') return semestreDisciplinas['logistica_sexto'];
            }
            if (curso === 'GESTÃO EMPRESARIAL') {
                if (semestre === 'primeiro') return semestreDisciplinas['gestao_primeiro'];
                if (semestre === 'segundo') return semestreDisciplinas['gestao_segundo'];
                if (semestre === 'terceiro') return semestreDisciplinas['gestao_terceiro'];
                if (semestre === 'quarto') return semestreDisciplinas['gestao_quarto'];
                if (semestre === 'quinto') return semestreDisciplinas['gestao_quinto'];
                if (semestre === 'sexto') return semestreDisciplinas['gestao_sexto'];
            }
            // Para ADS, GTI, AMS - usar as chaves diretas
            return semestreDisciplinas[semestre];
        }

        // Função para popular o campo Professor baseado na Aula e Semestre selecionados
        // Esta função agora define o valor do campo readonly
        function popularProfessorPorAula(semestreSelecionado, aulaSelecionada, professorSalvo = '') {
             console.log('Dentro de popularProfessorPorAula. Semestre:', semestreSelecionado, 'Aula:', aulaSelecionada, 'Professor Salvo:', professorSalvo);
             const inputProfessor = $('#formEditarSala input[name=professor]');

             // Determinar o curso baseado na turma sendo editada
             const curso = determinarCursoDaTurma(salaEditando ? salaEditando.textContent : '');
             console.log('Curso detectado:', curso);
             
             // Obter as disciplinas corretas baseado no curso e semestre
             const disciplinasDoSemestre = obterDisciplinasPorCursoESemestre(curso, semestreSelecionado);
             let professorAssociado = '';

             if (disciplinasDoSemestre && aulaSelecionada) {
                 const disciplinaEncontrada = disciplinasDoSemestre.find(item => item.disciplina === aulaSelecionada);
                 if (disciplinaEncontrada) {
                     professorAssociado = disciplinaEncontrada.professor;
                     console.log('Professor associado encontrado:', professorAssociado);
                 }
             }

             // Define o valor do campo readonly
             inputProfessor.val(professorAssociado);

             console.log('Finalizou popularProfessorPorAula.');
         }

        // Função para atualizar os contadores (ajustar para usar os spans)
        function atualizarContadoresSalas() {
            const disponiveis = document.querySelectorAll('#painelSalas .drag-sala').length;
            let ocupadas = 0;
            // Determine the active map
            const mapaAtivo = $('#modalMapa .mapa-img').attr('src').includes('planta2F') ? 'planta2F' : 'planta';

            document.querySelectorAll('#modalMapa .slot').forEach(slot => {
                // Only count rooms in slots belonging to the active map
                if (slot.getAttribute('data-mapa') === mapaAtivo && slot.querySelector('.drag-sala')) {
                     ocupadas++;
                }
            });
            document.getElementById('numDisponiveis').textContent = disponiveis;
            document.getElementById('numOcupadas').textContent = ocupadas;
        }

        // Função para abrir o modal de salas do slot (para slots com >1 sala)
        function abrirModalSalasSlot(salas, slotId) {
            console.log('Inside abrirModalSalasSlot - slotId:', slotId);
            const conteudoSalasSlotDiv = document.getElementById('conteudoSalasSlot');
            if (!conteudoSalasSlotDiv) {
                console.error('Element #conteudoSalasSlot not found!');
                return;
            }

            let html = `<div class='mb-2'><b>Slot:</b> ${slotId}</div>`;
            html += `<ul class='nav nav-tabs' id='abasSalasSlot' role='tablist'>`;
            salas.forEach((sala, i) => {
                html += `<li class='nav-item'><a class='nav-link${i===0?' active':''}' id='abaSala${i}' data-toggle='tab' href='#tabSala${i}' role='tab'>${sala.textContent.trim()}</a></li>`;
            });
            html += `</ul><div class='tab-content mt-3'>`;
              salas.forEach((s, i) => {
                const prof = s.getAttribute('data-professor') || '';
                const horario = s.getAttribute('data-horario') || '';
                const dia = s.getAttribute('data-dia') || '';
                const aula = s.getAttribute('data-aula') || '';
                // const textoAula = $('#formEditarSala select[name="aula"] option[value="' + aula + '"]').text() || aula || '-'; // Linha original comentada

                // Adicionando definições para textoHorario e textoDiaModal antes de usá-las
                const textoHorario = obterTextoHorario(horario);

                let textoDiaModal = dia || '-';
                if (dia) {
                    try {
                        const [year, month, day] = dia.split('-');
                        textoDiaModal = `${day}/${month}/${year}`;
                    } catch (e) {
                        console.error('Error formatting date for modal:', e);
                        textoDiaModal = dia;
                    }
                }

                // Obter texto da Aula
                const aulaSelect = $('#formEditarSala select[name="aula"]');
                const textoAula = aulaSelect.find('option[value="' + aula + '"]').text() || aula || '-';

                html += `<div class='tab-pane fade${i===0?' show active':''}' id='tabSala${i}' role='tabpanel'>`;
                html += `<div><b>Professor:</b> ${prof || '-'}</div>`;
                html += `<div><b>Aula:</b> ${textoAula}</div>`;
                html += `<div><b>Horário:</b> ${textoHorario}</div>`;
                html += `<div><b>Dia:</b> ${textoDiaModal}</div>`;
                html += `<a href='#' class='btn btn-primary btn-sm editar-sala-modal mt-2' data-salaid='${s.id}'>Editar</a> `;
                html += `<a href='#' class='btn btn-danger btn-sm remover-sala-slot mt-2' data-salaid='${s.id}'>Remover do slot</a>`;
                html += `</div>`;
            }); // Final do forEach
            html += `</div>`;
            console.log('Generated HTML for modalSalasSlot:', html);
            conteudoSalasSlotDiv.innerHTML = html;
            $('#modalSalasSlot').modal('show');
        }
        // --- End Function Definitions ---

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

        // Drag and Drop para salas e slots DENTRO DO MODAL
        function setupDragDropModal() {
            console.log('--- setupDragDropModal initiated ---'); // Log de início

            const painelSalas = document.getElementById('painelSalas');
            const slots = document.querySelectorAll('#modalMapa .slot');
            let salaArrastando = null;
            let slotOrigem = null;
            let salaEditando = null;

            // Inicializar handlers drag/drop para salas do painel
            painelSalas.querySelectorAll('.drag-sala').forEach(sala => {
                adicionarEventListenersDragSala(sala);
             });

             // Permitir drop no painel de salas
             painelSalas.addEventListener('dragover', (e) => {
                 // Permitir drop apenas se o target for o próprio painel
                 if (e.target.id === 'painelSalas') {
                    e.preventDefault();
                    painelSalas.classList.add('over');
                 }
             });
             painelSalas.addEventListener('dragleave', () => {
                 painelSalas.classList.remove('over');
             });
             painelSalas.addEventListener('drop', (e) => {
                 // Permitir drop apenas se o target for o próprio painel
                 if (e.target.id === 'painelSalas') {
                     e.preventDefault();
                     painelSalas.classList.remove('over');
                     const salaId = e.dataTransfer.getData('text/plain');
                     const sala = document.getElementById(salaId);

                     // Se a sala já está em algum slot, remove de lá e cria nova instância
                     if (sala && sala.parentElement && sala.parentElement.classList.contains('slot')) {
                         sala.parentElement.removeChild(sala);
                         console.log('Removed sala from previous slot.');
                         
                         // Criar nova instância da turma no painel
                         criarNovaInstanciaTurma(salaId, sala.textContent);
                     }
                      // Se a sala está no painel, remove de lá
                      if (sala && sala.parentElement && sala.parentElement.id === 'painelSalas') {
                          sala.parentElement.removeChild(sala);
                          console.log('Removed sala from panel.');
                      }
                     if (sala) {
                         e.target.appendChild(sala);
                         console.log('Appended sala to target slot.', e.target.id);
                         sala.setAttribute('tabindex', '0');
                         atualizarPopoverSala(sala);
                     }
                     atualizarContadoresSalas();
                     renderizarSlots();
                     console.log('renderizarSlots called after drop.');
                 }
             });

            // Permitir drag/drop nos slots (apenas nos visíveis)
            slots.forEach(slot => {
                slot.addEventListener('dragover', (e) => {
                    // Find the closest slot element, starting from the target
                    const targetSlot = e.target.closest('.slot');
                    // Permitir drop apenas em slots visíveis
                    if (targetSlot && window.getComputedStyle(targetSlot).display !== 'none') {
                        e.preventDefault();
                        targetSlot.classList.add('over');
                    }
                });
                slot.addEventListener('dragleave', (e) => {
                    const targetSlot = e.target.closest('.slot');
                    if (targetSlot) {
                         targetSlot.classList.remove('over');
                      }
                });
                 slot.addEventListener('drop', (e) => {
                     // Find the closest slot element, starting from the target
                     const targetSlot = e.target.closest('.slot');
                     if (targetSlot && window.getComputedStyle(targetSlot).display !== 'none') {
                         e.preventDefault();
                         targetSlot.classList.remove('over');
                         const salaId = e.dataTransfer.getData('text/plain');
                         const sala = document.getElementById(salaId);

                         // Verificar conflitos antes de permitir o drop
                         if (sala) {
                             const horario = sala.getAttribute('data-horario') || '';
                             const dia = sala.getAttribute('data-dia') || '';
                             
                             if (verificarConflitoFrontend(targetSlot.id, horario, dia, salaId)) {
                                 // Mostrar aviso de conflito e não permitir o drop
                                 alert('⚠️ CONFLITO DETECTADO!\n\nJá existe uma turma alocada no mesmo horário e dia nesta sala.\n\nPor favor, escolha uma sala diferente ou altere o horário/dia.');
                                 return;
                             }
                         }

                         // Se a sala já está em algum slot, remove de lá
                         if (sala && sala.parentElement && sala.parentElement.classList.contains('slot')) {
                             sala.parentElement.removeChild(sala);
                             console.log('Removed sala from previous slot.');
                         }
                          // Se a sala está no painel, remove de lá e cria uma nova instância
                          if (sala && sala.parentElement && sala.parentElement.id === 'painelSalas') {
                              sala.parentElement.removeChild(sala);
                              console.log('Removed sala from panel.');
                              
                              // Criar nova instância da turma no painel
                              criarNovaInstanciaTurma(salaId, sala.textContent);
                          }
                         if (sala) {
                             targetSlot.appendChild(sala); // Append to the target slot found with closest()
                             console.log('Appended sala to target slot.', targetSlot.id);
                             sala.setAttribute('tabindex', '0');
                             atualizarPopoverSala(sala);
                         }
                         atualizarContadoresSalas();
                         renderizarSlots();
                         console.log('renderizarSlots called after drop.');
                     }
                 });
            });

            // --- Load saved assignments from database ---
            console.log('Attempting to load saved assignments:', savedAssignments); // Log dos dados salvos

            if (savedAssignments) {
                // Primeiro, garantir que todos os elementos de sala existem no DOM
                for (const slotId in savedAssignments) {
                    if (savedAssignments.hasOwnProperty(slotId)) {
                        const roomAssignments = savedAssignments[slotId];
                        let roomId = typeof roomAssignments === 'string' ? roomAssignments : roomAssignments.room_id;
                        if (!roomId) {
                            console.error('roomId está undefined ao criar sala!', roomAssignments);
                            continue; // Não cria sala sem id válido
                        }
                        if (!document.getElementById(roomId)) {
                            const sala = document.createElement('div');
                            sala.className = 'drag-sala rounded-md shadow-sm';
                            sala.draggable = true;
                            sala.id = roomId; // Use roomId como id
                            sala.textContent = roomId + ' SEMESTRE'; // Exibe o nome correto
                            document.getElementById('painelSalas').appendChild(sala);
                            atualizarPopoverSala(sala); // Garante popover para salas criadas
                        } else {
                            atualizarPopoverSala(document.getElementById(roomId)); // Garante popover para salas já existentes
                        }
                    }
                }
                // Agora distribuir as salas nos slots
                for (const slotId in savedAssignments) {
                    if (savedAssignments.hasOwnProperty(slotId)) {
                        const roomAssignments = savedAssignments[slotId];
                        let roomId = typeof roomAssignments === 'string' ? roomAssignments : roomAssignments.room_id;
                        const targetSlot = document.getElementById(slotId);
                        if (!roomId) {
                            console.error('roomId está undefined ao distribuir sala no slot!', roomAssignments);
                            continue; // Não distribui sala sem id válido
                        }
                        if (!document.getElementById(roomId)) {
                            const sala = document.createElement('div');
                            sala.className = 'drag-sala rounded-md shadow-sm';
                            sala.draggable = true;
                            sala.id = roomId;
                            sala.textContent = (roomId ? roomId + ' SEMESTRE' : 'SALA SEM NOME');
                            document.getElementById('painelSalas').appendChild(sala);
                            atualizarPopoverSala(sala); // Garante popover para salas criadas
                        } else {
                            atualizarPopoverSala(document.getElementById(roomId)); // Garante popover para salas já existentes
                        }
                        const roomElement = document.getElementById(roomId);
                        if (roomElement && targetSlot) {
                            // Remove todas as salas antigas do slot antes de adicionar a nova
                            targetSlot.querySelectorAll('.drag-sala').forEach(s => targetSlot.removeChild(s));
                            targetSlot.appendChild(roomElement);
                            // Set saved data attributes se for objeto
                            if (typeof roomAssignments === 'object') {
                                roomElement.setAttribute('data-professor', roomAssignments.professor || '');
                                roomElement.setAttribute('data-aula', roomAssignments.aula || '');
                                roomElement.setAttribute('data-horario', roomAssignments.horario || '');
                                roomElement.setAttribute('data-dia', roomAssignments.dia || '');
                                roomElement.setAttribute('data-semestre', roomAssignments.semestre || '');
                            }
                            atualizarPopoverSala(roomElement); // Garante popover para salas restauradas no slot
                        }
                    }
                }
            }
            // --- End Load saved assignments ---

            // Adicionar listeners para os botões de troca de mapa
            $('#btnMapaPlanta').on('click', function() { switchMap('planta'); });
            $('#btnMapaPlanta2F').on('click', function() { switchMap('planta2F'); });

            // Inicializar com o mapa 2F (como estava antes)
             switchMap('planta2F');
            // Inicializar contadores
            atualizarContadoresSalas();

             console.log('--- setupDragDropModal finished ---'); // Log de fim
             // Adicionar um pequeno delay e verificar o pai das salas novamente
             setTimeout(() => {
                 document.querySelectorAll('#modalMapa .slot .drag-sala').forEach(sala => {
                     console.log(`Sala ${sala.id} parent after setupDragDropModal timeout: ${sala.parentElement ? sala.parentElement.id : 'none'}`);
                 });
             }, 500);
        }

        // Função para renderizar os slots visíveis baseado no mapa ativo (Moved outside setupDragDropModal)
        function renderizarSlots() {
            console.log('--- Starting renderizarSlots ---');
            // Log all drag-sala elements and their parent/display state globally
            console.log('renderizarSlots - Global state of .drag-sala elements:', Array.from(document.querySelectorAll('.drag-sala')).map(s => s.id + ': Parent -> ' + (s.parentElement ? s.parentElement.id : 'none') + ': Display -> ' + s.style.display + ': Visibility -> ' + s.style.visibility + ': OffsetParent -> ' + (s.offsetParent ? s.offsetParent.id : 'none')));

            document.querySelectorAll('#modalMapa .slot').forEach(slot => {
                const salas = Array.from(slot.querySelectorAll('.drag-sala'));
                console.log('renderizarSlots - Processing Slot:', slot.id, ', Found salas BEFORE processing:', salas.length);
                // Log individual salas found in this slot and their display state BEFORE processing
                salas.forEach(s => console.log('  - Sala in slot ', slot.id, '(BEFORE processing):', s.id, ': Display -> ', s.style.display, ': Visibility -> ', s.style.visibility));

                // Remove botões antigos
                const btnAntigo = slot.querySelector('.btn-ver-salas-slot');
                if (btnAntigo) btnAntigo.remove();

                // Só processa slots do mapa ativo
                const mapaAtivo = $('#modalMapa .mapa-img').attr('src').includes('planta2F') ? 'planta2F' : 'planta';
                if (slot.getAttribute('data-mapa') !== mapaAtivo) {
                    slot.style.display = 'none';
                    // Move salas em slots do mapa inativo de volta para o painel (opcional, depende da UX desejada)
                    // salas.forEach(sala => painelSalas.appendChild(sala));
                } else {
                    slot.style.display = ''; // Mostra o slot do mapa ativo
                    if (salas.length > 1) {
                        // Esconde as salas
                        salas.forEach(sala => sala.style.display = 'none');
                        // Adiciona botão para ver salas
                        const btn = document.createElement('button');
                        btn.className = 'btn btn-sm btn-secondary btn-ver-salas-slot mt-1';
                        btn.textContent = `Ver Salas (${salas.length})`;
                        btn.onclick = function() {
                            abrirModalSalasSlot(salas, slot.id);
                        };
                        slot.appendChild(btn);
                        console.log('Created and added new Ver Salas button to', slot.id);

                        // Esconde as salas individuais neste slot quando o botão aparece
                        salas.forEach(s => {
                            s.style.display = 'none';
                            console.log(`  - Hiding individual sala ${s.id} in slot ${slot.id} (>1 room) - SET display='none'` );
                        });

                    } else {
                        // Se há 0 ou 1 sala, mostra a sala (se existir) e remove o botão
                        console.log('renderizarSlots - Slot ', slot.id, ': <= 1 sala found. Showing individual sala(s) and removing button.');
                        // Mostra as salas (se houver) e remove o botão
                        salas.forEach(s => {
                            s.style.display = ''; // Use '' para restaurar o display padrão (flex ou block)
                            s.style.visibility = ''; // Garante visibilidade
                            console.log(`  - Showing individual sala ${s.id} in slot ${slot.id} (<=1 room) - SET display='' visibility=''` );
                        });
                        // Ensure Ver Salas button is removed if it exists
                        const btnAntigo = slot.querySelector('.btn-ver-salas-slot');
                        if (btnAntigo) btnAntigo.remove();
                    }
                }
                console.log(`renderizarSlots - Final display state for slot ${slot.id}: ${slot.style.display}`);
                Array.from(slot.querySelectorAll('.drag-sala')).forEach(s => console.log(`  - Final display state for sala ${s.id} in slot ${slot.id}: ${s.style.display}`));
            });
            // Ensure salas in the panel are visible
            document.querySelectorAll('#painelSalas .drag-sala').forEach(sala => {
                sala.style.display = ''; // Or 'block' if needed for panel layout
                // console.log('Ensured sala in panel is visible:', sala.id);
            });
            console.log('renderizarSlots finished.');
        }

        // Função para trocar o mapa (Moved outside setupDragDropModal)
        function switchMap(mapName) {
            const img = $('#modalMapa .mapa-img');
            const btnPlanta = $('#btnMapaPlanta');
            const btnPlanta2F = $('#btnMapaPlanta2F');

            if (mapName === 'planta') {
                img.attr('src', 'planta.jpg');
                btnPlanta.removeClass('btn-secondary').addClass('btn-primary');
                btnPlanta2F.removeClass('btn-primary').addClass('btn-secondary');
            } else {
                img.attr('src', 'planta2F.jpg');
                 btnPlanta2F.removeClass('btn-secondary').addClass('btn-primary');
                btnPlanta.removeClass('btn-primary').addClass('btn-secondary');
            }
            renderizarSlots();
        }

        let salaEditando = null; // Variável global para a sala que está sendo editada

        // New function to open the edit modal and populate it
        function openEditModalWithRoomData(roomElement) {
             console.log('Inside openEditModalWithRoomData for room:', roomElement.id);
             salaEditando = roomElement; // Set the global variable

             // Limpar os campos do formulário antes de preencher
             $('#formEditarSala')[0].reset(); // Reseta o formulário para os valores padrão
              // Esconder o campo de aulas inicialmente
             $('#form-group-aulas').slideUp();

             // Preencher o formulário com dados já existentes (se houver)
             const prof = salaEditando.getAttribute('data-professor') || '';
             const horario = salaEditando.getAttribute('data-horario') || '';
             const dia = salaEditando.getAttribute('data-dia') || '';
             const aula = salaEditando.getAttribute('data-aula') || '';
             const semestre = salaEditando.getAttribute('data-semestre') || ''; // <--- Ler o semestre salvo
             console.log('Dados da sala - Semestre:', semestre, 'Professor:', prof, 'Aula:', aula, 'Horário:', horario, 'Dia:', dia);

             // Extrair semestre da turma se não estiver salvo nos dados
             let semestreParaUsar = semestre;
             if (!semestreParaUsar && salaEditando.textContent) {
                 // Extrair semestre do texto da turma e mapear para o valor correto do dropdown
                 const textoTurma = salaEditando.textContent.trim();
                 semestreParaUsar = mapearSemestreDaTurma(textoTurma);
                 console.log('Semestre extraído da turma:', textoTurma, '-> Mapeado para:', semestreParaUsar);
             }

             // Travar o campo semestre e definir o valor
             const semestreSelect = $('#formEditarSala select[name=semestre]');
             semestreSelect.val(semestreParaUsar);
             semestreSelect.prop('disabled', true);
             semestreSelect.css('background-color', '#f8f9fa');
             semestreSelect.css('cursor', 'not-allowed');

             // Popular horários baseado na turma
             if (salaEditando.textContent) {
                 popularHorariosPorCurso(salaEditando.textContent.trim());
             }

             // Se houver um semestre, popular as aulas e, em seguida, o professor
             if (semestreParaUsar) {
                 // Popular as aulas para o semestre, passando a aula salva para pré-selecionar
                 popularAulasPorSemestre(semestreParaUsar, aula);

                 // Depois que popularAulasPorSemestre terminar e pré-selecionar a aula,
                 // precisamos garantir que o professor correto seja selecionado baseado na aula e semestre.
                 // Vamos disparar o evento change no dropdown de aula se houver uma aula salva.
                 if (aula) {
                     // Seleciona a aula e dispara o evento change para popular o professor
                     $('#formEditarSala select[name=aula]').val(aula).trigger('change');
                 } else {
                     // Se não houver aula salva (mas há semestre), ainda precisamos popular o professor dropdown (ficará vazio) +
                     popularProfessorPorAula(semestreParaUsar, ''); // Chama com aula vazia para popular dropdown do professor (com opção padrão)
                 }

                 // Agora que o professor foi definido, podemos tentar pré-selecionar o professor salvo. +
                 if (prof) {
                     $('#formEditarSala input[name=professor]').val(prof);
                 }

             } else {
                 // Se não há semestre salvo, limpar dropdowns de aula e professor
                 popularAulasPorSemestre(''); // Isso vai esconder o campo de aulas e limpar o professor
                 // O professor já foi limpo por popularAulasPorSemestre
             }

             // Pré-selecionar outros campos
             $('#formEditarSala select[name=horario]').val(horario);
             $('#formEditarSala input[name=dia]').val(dia); // Data format YYYY-MM-DD


             $('#modalEditarSala').modal('show');
             console.log('Modal should be showing now');
        }

        // Função para mapear o nome da turma para o valor do dropdown de semestre
        function mapearSemestreDaTurma(textoTurma) {
            // Mapear nomes das turmas para os valores do dropdown
            const mapeamentoSemestres = {
                // AMS - Novas opções
                'LOG A.M.S. (2º Ano)': 'segundo',
                'PG A.M.S. (1º Ano A)': 'primeiro',
                'PG A.M.S. (1º Ano B)': 'primeiro',
                'PG A.M.S. (2º Ano A)': 'segundo',
                
                // GTI
                'GTI 6º Semestre': 'sexto',  // 6º período = 6º semestre
                'GTI 5º Semestre': 'quinto', // 5º período = 5º semestre
                
                // ADS - Mapeamento direto: 1º Período = 1º Semestre
                'ADS 1º Semestre': 'primeiro',  // 1º período = 1º semestre
                'ADS 2º Semestre': 'segundo',  // 2º período = 2º semestre  
                'ADS 3º Semestre': 'terceiro', // 3º período = 3º semestre
                'ADS 4º Semestre': 'quarto',   // 4º período = 4º semestre
                'ADS 5º Semestre': 'quinto',   // 5º período = 5º semestre
                
                // MARKETING - Mapeamento direto: 1º Período = 1º Semestre
                'Marketing 1º Semestre': 'primeiro',  // 1º semestre
                'Marketing 2º Semestre': 'segundo',     // 2º semestre
                'Marketing 3º Semestre': 'terceiro',   // 3º semestre
                'Marketing 4º Semestre': 'quarto',     // 4º semestre
                
                // LOGÍSTICA - Mapeamento direto: 5º Período = 5º Semestre
                'Logística 5º Semestre': 'quinto',     // 5º semestre
                'Logística 6º Semestre': 'sexto',      // 6º semestre
                
                // GESTÃO EMPRESARIAL - Mapeamento direto: 1º Período = 1º Semestre
                'Gestão Empresarial 1º Semestre': 'primeiro',  // 1º semestre
                'Gestão Empresarial 2º Semestre': 'segundo',   // 2º semestre
                'Gestão Empresarial 3º Semestre': 'terceiro', // 3º semestre
                'Gestão Empresarial 4º Semestre': 'quarto',   // 4º semestre
                'Gestão Empresarial 5º Semestre': 'quinto',   // 5º semestre
                'Gestão Empresarial 6º Semestre': 'sexto'     // 6º semestre
            };
            
            console.log('Mapeando turma:', textoTurma, '->', mapeamentoSemestres[textoTurma]);
            return mapeamentoSemestres[textoTurma] || '';
        }

        // Função para popular horários baseado no curso da turma
        function popularHorariosPorCurso(textoTurma) {
            const horarioSelect = $('#horarioSelect');
            
            // Limpar opções atuais
            horarioSelect.empty();
            horarioSelect.append('<option value="">-- Selecione um horário --</option>');
            
            // Determinar o curso baseado no texto da turma
            let curso = '';
            if (textoTurma.includes('ADS')) {
                curso = 'ADS';
            } else if (textoTurma.includes('GTI')) {
                curso = 'GTI';
            } else if (textoTurma.includes('LOG A.M.S.') || textoTurma.includes('PG A.M.S.')) {
                curso = 'AMS';
            } else if (textoTurma.includes('Marketing')) {
                curso = 'MARKETING';
            } else if (textoTurma.includes('Logística')) {
                curso = 'LOGÍSTICA';
            } else if (textoTurma.includes('Gestão Empresarial')) {
                curso = 'GESTÃO EMPRESARIAL';
            }
            
            // Popular horários baseado no curso
            if (curso && horariosPorCurso[curso]) {
                horariosPorCurso[curso].forEach(horario => {
                    const option = document.createElement('option');
                    option.value = horario.value;
                    option.textContent = horario.text;
                    horarioSelect.append(option);
                });
                console.log('Horários carregados para curso:', curso);
            } else {
                console.log('Curso não identificado ou sem horários:', curso);
            }
        }

        // Função para obter o texto do horário baseado no valor
        function obterTextoHorario(valorHorario) {
            if (!valorHorario) return '-';
            
            // Mapear todos os horários disponíveis
            const mapeamentoHorarios = {
                // ADS
                '19:00-20:40': '19h às 20:40',
                '20:50-22:30': '20:50 às 22:30',
                
                // GTI
                '08:00-09:40': '08h às 9:40',
                '09:50-11:30': '09:50 às 11:30',
                
                // AMS
                '07:00-08:50': '07h às 8:50',
                '08:50-10:50': '08:50 às 10:50',
                '10:50-12:30': '10:50 às 12:30'
            };
            
            return mapeamentoHorarios[valorHorario] || valorHorario;
        }

        // Função para reabilitar o campo semestre quando o modal for fechado
        function reabilitarCampoSemestre() {
            const semestreSelect = $('#formEditarSala select[name=semestre]');
            semestreSelect.prop('disabled', false);
            semestreSelect.css('background-color', '');
            semestreSelect.css('cursor', '');
            
            // Limpar horários também
            const horarioSelect = $('#horarioSelect');
            horarioSelect.empty();
            horarioSelect.append('<option value="">-- Selecione um horário --</option>');
        }


        // Evento para abrir modal ao clicar em Editar no popover
        $(document).on('click', '.editar-sala', function(e) {
            e.preventDefault();
            console.log('Editar button clicked');
            // Pega a sala associada ao popover aberto
            const popoverElement = $(this).closest('.popover');
            salaEditando = $(`[aria-describedby="${popoverElement.attr('id')}"]`)[0]; // Set salaEditando here

            console.log('salaEditando:', salaEditando);

            if (salaEditando) {
                openEditModalWithRoomData(salaEditando); // Call the new function
                // Fechar popover
                $(salaEditando).popover('hide');
            } else {
                console.error('Could not find room element associated with popover for editing.');
            }
        });

        // Evento para abrir modal ao clicar em Editar no modal de salas do slot (para >1 sala)
        $(document).on('click', '.editar-sala-modal', function(e) {
             e.preventDefault();
             console.log('Editar button (modal) clicked');
             const salaId = $(this).data('salaid');
             const salaParaEditar = document.getElementById(salaId);
             console.log('Sala to edit (from modal button):', salaParaEditar);

             if (salaParaEditar) {
                 openEditModalWithRoomData(salaParaEditar); // Call the new function
                 // Fechar o modal de salas do slot
                 $('#modalSalasSlot').modal('hide');
             } else {
                 console.error('Could not find room element for ID:', salaId, 'to edit from modal.');
             }
        });

        // Event listener para o campo Professor removido - agora é readonly

        // Função para popular o select de aulas baseado no professor
        function popularAulasProfessor(professorNome, aulaSalva) {
            console.log('Inside popularAulasProfessor - professorNome:', professorNome, 'aulaSalva:', aulaSalva);
            const selectAula = $('#formEditarSala select[name=aula]');
            selectAula.empty(); // Limpa as opções atuais
            selectAula.append('<option value="">-- Selecione uma aula --</option>'); // Adiciona a opção padrão

            const aulasDoProfessor = professorAulas[professorNome.toLowerCase()]; // Busca as aulas (case-insensitive)
            console.log('Aulas found for professor:', aulasDoProfessor);

            if (aulasDoProfessor) {
                console.log('Populating select with aulas:', aulasDoProfessor);
                aulasDoProfessor.forEach(aula => {
                    selectAula.append($('<option>').val(aula).text(aula));
                });
                $('#form-group-aulas').slideDown(); // Mostra o campo de aulas
                if (aulaSalva) {
                    console.log('Attempting to pre-select saved aula:', aulaSalva);
                    selectAula.val(aulaSalva); // Pré-seleciona a aula salva, se existir
                }
            } else {
                console.log('No aulas found for professor, hiding field.');
                $('#form-group-aulas').slideUp(); // Esconde o campo de aulas
                selectAula.val(''); // Garante que nenhuma opção de aula fique selecionada
            }
        }

        // Campo Professor agora é readonly - não precisa de inicialização
        $(document).ready(function() {

            // --- Event Listeners para Sistema de Seleção de Turmas ---
            
            // Listener para mudança de curso
            $('#cursoSelect').on('change', function() {
                const curso = $(this).val();
                popularSemestres(curso);
            });
            
            // Listener para mudança de semestre
            $('#semestreSelect').on('change', function() {
                const curso = $('#cursoSelect').val();
                const semestre = $(this).val();
                const adicionarBtn = $('#adicionarTurmaBtn');
                
                if (curso && semestre) {
                    adicionarBtn.prop('disabled', false);
                } else {
                    adicionarBtn.prop('disabled', true);
                }
            });
            
            // Listener para botão adicionar turma
            $('#adicionarTurmaBtn').on('click', function() {
                adicionarTurmaAoPainel();
            });
            
            // Listener para botão limpar turmas
            $('#limparTurmasBtn').on('click', function() {
                limparTurmas();
            });
            
            // Listener para quando o modal de edição for fechado
            $('#modalEditarSala').on('hidden.bs.modal', function() {
                reabilitarCampoSemestre();
            });

            // Validação de data para impedir seleção de datas passadas
            $('#formEditarSala input[name=dia]').on('change', function() {
                const dataSelecionada = new Date($(this).val());
                const hoje = new Date();
                hoje.setHours(0, 0, 0, 0); // Zerar horas para comparar apenas a data
                
                if (dataSelecionada < hoje) {
                    alert('Não é possível selecionar uma data que já passou. Por favor, selecione uma data a partir de hoje.');
                    $(this).val(''); // Limpar o campo
                    return false;
                }
            });

            // --- Novos Event Listeners para Semestre e Aula ---

            // Listener para o dropdown de Semestre
            $('#formEditarSala select[name=semestre]').on('change', function() {
                const semestreSelecionado = $(this).val();
                console.log('Evento change no Semestre. Semestre selecionado:', semestreSelecionado);
                // Popula as aulas baseadas no semestre selecionado
                popularAulasPorSemestre(semestreSelecionado);
                // A função popularAulasPorSemestre já limpa o professor
            });

            // Listener para o dropdown de Aula
            $('#formEditarSala select[name=aula]').on('change', function() {
                const aulaSelecionada = $(this).val();
                const semestreSelecionado = $('#formEditarSala select[name=semestre]').val();
                console.log('Evento change na Aula. Aula selecionada:', aulaSelecionada, 'Semestre:', semestreSelecionado);
                // Popula o professor baseado na aula e semestre selecionados
                popularProfessorPorAula(semestreSelecionado, aulaSelecionada);
            });

            // --- Fim dos Novos Event Listeners ---
        });

        // Salvar dados do formulário na sala
        $('#formEditarSala').on('submit', function(e) {
            e.preventDefault();
            if (!salaEditando) return;

            // Validação adicional de data antes do envio
            const dataSelecionada = new Date($('#formEditarSala input[name=dia]').val());
            const hoje = new Date();
            hoje.setHours(0, 0, 0, 0);
            
            if (dataSelecionada < hoje) {
                alert('Não é possível salvar com uma data que já passou. Por favor, selecione uma data a partir de hoje.');
                return false;
            }

            // Get the slot ID (parent element of the sala)
            const slotId = salaEditando.parentElement.id;
            const roomId = salaEditando.id;

            // Get form data
            const formData = {
                action: 'edit_room',
                slot_id: slotId,
                room_id: roomId,
                professor: $('#formEditarSala input[name=professor]').val(),
                aula: $('#formEditarSala select[name=aula]').val(),
                horario: $('#formEditarSala select[name=horario]').val(),
                dia: $('#formEditarSala input[name=dia]').val(),
                semestre: $('#formEditarSala select[name=semestre]').val()
            };

            // Send data to server
            $.ajax({
                url: window.location.href,
                method: 'POST',
                data: formData,
                dataType: 'json', // Explicitly expect JSON
                success: function(response) {
                    console.log('Server response:', response);
                    if (response && response.success) {
                        // Update the sala attributes
                        salaEditando.setAttribute('data-professor', formData.professor);
                        salaEditando.setAttribute('data-aula', formData.aula);
                        salaEditando.setAttribute('data-horario', formData.horario);
                        salaEditando.setAttribute('data-dia', formData.dia);
                        salaEditando.setAttribute('data-semestre', formData.semestre);

                        // Update the popover
                        atualizarPopoverSala(salaEditando);

                        // Show success message
                        alert('Sala atualizada com sucesso!');

                        // Close the modal
                        $('#modalEditarSala').modal('hide');
                        
                        // Reabilitar campo semestre
                        reabilitarCampoSemestre();
                    } else {
                        alert('Erro ao salvar: ' + (response ? response.message : 'Resposta inválida do servidor'));
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error('AJAX Error:', textStatus, errorThrown, jqXHR);
                    alert('Erro ao comunicar com o servidor. Por favor, tente novamente.');
                }
            });
        });

        // Ao fechar o modal de edição, garantir que o scroll do modal mapa volte
        $('#modalEditarSala').on('hidden.bs.modal', function () {
            if ($('#modalMapa').hasClass('show')) {
                $('body').addClass('modal-open');
            }
        });

        // Ao fechar o modal de duplicação, garantir que o scroll do modal mapa volte
        $('#modalDuplicarDias').on('hidden.bs.modal', function () {
            if ($('#modalMapa').hasClass('show')) {
                $('body').addClass('modal-open');
            }
        });

        // Ao fechar o modal de salas do slot, garantir que o scroll do modal mapa volte
        $('#modalSalasSlot').on('hidden.bs.modal', function () {
            if ($('#modalMapa').hasClass('show')) {
                $('body').addClass('modal-open');
            }
        });

        // Abrir modal ao clicar no mapa
        document.getElementById('abrirModalMapa').addEventListener('click', function() {
            $('#modalMapa').modal('show');
            setTimeout(setupDragDropModal, 300); // Garante que o DOM do modal está pronto
        });

        function atualizarPopoverSala(sala) {
            const prof = sala.getAttribute('data-professor') || '';
            const aula = sala.getAttribute('data-aula') || '';
            const horario = sala.getAttribute('data-horario') || '';
            const dia = sala.getAttribute('data-dia') || '';

            // Format date to DD/MM/YYYY for display
            let textoDia = dia;
            if (dia) {
                try {
                    const [year, month, day] = dia.split('-');
                    textoDia = `${day}/${month}/${year}`;
                } catch (e) {
                    console.error('Error formatting date:', e);
                    textoDia = dia; // Fallback to raw value on error
                }
            }

            let info = '';
            if (prof || horario || dia || aula) {
                info = '<div style="margin-bottom:8px;">';
                if (prof) {
                    info += '<div><b>Professor:</b> ' + prof + '</div>';
                }
                if (aula) {
                    // Get text from the corresponding option in the modal form\'s select
                    const aulaSelect = $('#formEditarSala select[name="aula"]');
                    const textoAula = aulaSelect.find('option[value="' + aula + '"]').text() || aula;
                    info += '<div><b>Aula:</b> ' + textoAula + '</div>';
                }
                if (horario) {
                     // Get text from the corresponding option in the modal form\'s select
                     const textoHorario = obterTextoHorario(horario);
                    info += '<div><b>Horário:</b> ' + textoHorario + '</div>';
                }
                if (dia) {
                    info += '<div><b>Dia:</b> ' + textoDia + '</div>';
                }
                info += '</div>';
            }
            // Adiciona data-salaid no botão Remover
            const content = info + '<a href="#" class="btn btn-primary btn-sm editar-sala">Editar</a> <a href="#" class="btn btn-danger btn-sm remover-sala ml-1" data-salaid="'+sala.id+'">Remover</a>';
            $(sala).popover('dispose');
            $(sala).popover({
                trigger: 'click',
                placement: 'top',
                html: true,
                content: content,
                container: 'body'
            });
            // Salva referência direta à sala para uso no handler
            $(sala).data('popover-sala', sala);
        }

        // Adicionar JS para preencher a tabela ao abrir o modal
        $('#btnVerTabelaSalas').on('click', function() {
            const linhas = [];
            document.querySelectorAll('#modalMapa .slot').forEach(slot => {
                // Percorrer todas as salas dentro deste slot
                const salasNoSlot = slot.querySelectorAll('.drag-sala');
                const nomeSlot = slot.id;
                salasNoSlot.forEach(sala => {
                    const nomeSala = sala.textContent.trim();
                    const prof = sala.getAttribute('data-professor') || '';
                    const aula = sala.getAttribute('data-aula') || '';
                    const horario = sala.getAttribute('data-horario') || '';
                    const dia = sala.getAttribute('data-dia') || '';

                    // Get text for Aula and Horario from options using saved values
                    const aulaSelect = $('#formEditarSala select[name="aula"]');
                    const textoAula = aulaSelect.find('option[value="' + aula + '"]').text() || aula || '-';

                    // Obter texto do horário baseado no valor
                    const textoHorario = obterTextoHorario(horario);

                    // Format date for table display
                    let textoDiaTabela = dia || '-';
                    if (dia) {
                        try {
                            const [year, month, day] = dia.split('-');
                            textoDiaTabela = `${day}/${month}/${year}`;
                        } catch (e) {
                            console.error('Error formatting date for table:', e);
                            textoDiaTabela = dia;
                        }
                    }

                    linhas.push(`<tr><td>${nomeSlot}</td><td>${nomeSala}</td><td>${prof || '-'}</td><td>${textoAula}</td><td>${textoHorario}</td><td>${textoDiaTabela}</td></tr>`);
                });
            });
            if (linhas.length === 0) {
                linhas.push('<tr><td colspan="6" class="text-center">Nenhuma sala alocada nos slots.</td></tr>');
            }
            $('#tabelaSalasSlots tbody').html(linhas.join(''));
            // Chama a função para popular os dropdowns após preencher a tabela
            popularDropdownsTabelaSalas();
            $('#modalTabelaSalas').modal('show');
        });

        // Função para popular os dropdowns de filtro da tabela de salas
        function popularDropdownsTabelaSalas() {
            // Limpa as opções (menos a primeira)
            $('#filtroSala, #filtroTurma, #filtroProfessor, #filtroAula, #filtroHorario, #filtroDia').each(function() {
                $(this).find('option:not(:first)').remove();
            });

            // Pega todos os valores únicos de cada coluna
            $('#tabelaSalasSlots tbody tr').each(function() {
                const tds = $(this).find('td');
                if (tds.length < 6) return; // ignora linhas inválidas

                addOptionIfNotExists('#filtroSala', tds.eq(0).text());
                addOptionIfNotExists('#filtroTurma', tds.eq(1).text());
                addOptionIfNotExists('#filtroProfessor', tds.eq(2).text());
                addOptionIfNotExists('#filtroAula', tds.eq(3).text());
                addOptionIfNotExists('#filtroHorario', tds.eq(4).text());
                addOptionIfNotExists('#filtroDia', tds.eq(5).text());
            });

            function addOptionIfNotExists(selector, value) {
                if (value && $(selector + ' option').filter(function(){ return $(this).text() === value; }).length === 0) {
                    $(selector).append($('<option>').text(value).val(value));
                }
            }
        }

        // Filtro da tabela de salas ao selecionar nos dropdowns
        $('#filtroSala, #filtroTurma, #filtroProfessor, #filtroAula, #filtroHorario, #filtroDia').on('change', function() {
            const sala = $('#filtroSala').val();
            const turma = $('#filtroTurma').val();
            const professor = $('#filtroProfessor').val();
            const aula = $('#filtroAula').val();
            const horario = $('#filtroHorario').val();
            const dia = $('#filtroDia').val();

            $('#tabelaSalasSlots tbody tr').each(function() {
                const tds = $(this).find('td');
                const match =
                    (sala === "" || tds.eq(0).text() === sala) &&
                    (turma === "" || tds.eq(1).text() === turma) &&
                    (professor === "" || tds.eq(2).text() === professor) &&
                    (aula === "" || tds.eq(3).text() === aula) &&
                    (horario === "" || tds.eq(4).text() === horario) &&
                    (dia === "" || tds.eq(5).text() === dia);
                $(this).toggle(match);
            });
        });

        // --- Centralized Room Deletion Logic ---
        console.log('Antes de chamar handleRoomDeletion');
       function handleRoomDeletion(salaParaRemover, slotOrigem) {
   console.log('Chamando handleRoomDeletion do click');

    const slotId = slotOrigem ? slotOrigem.id : null;
    const roomId = salaParaRemover ? salaParaRemover.id : null;
    console.log('Antes do AJAX: slotId=', slotId, 'roomId=', roomId);

    if (!slotId || !roomId) {
        console.error('slotId ou roomId indefinido!');
        return;
    }

    if (!confirm('Tem certeza que deseja remover esta sala deste slot?')) {
        console.log('Remoção cancelada pelo usuário');
        return;
    }

    console.log('Chamando AJAX de remoção');
            // Send delete request to server
            $.ajax({
                url: window.location.href,
                method: 'POST',
                data: {
                    action: 'delete_room',
                    slot_id: slotId,
                    room_id: roomId
                },
                dataType: 'json',
                success: function(response) {
                    console.log('Resposta do AJAX de remoção:', response);
                    if (response && response.success) {
                        // Move a sala de volta para o painel lateral
                        const painelSalas = document.getElementById('painelSalas');
                        if (painelSalas && salaParaRemover) {
                            // Remove a sala do slot atual
                            if (salaParaRemover.parentElement) {
                                salaParaRemover.parentElement.removeChild(salaParaRemover);
                            }
                            // Adiciona a sala de volta ao painel
                            painelSalas.appendChild(salaParaRemover);
                            salaParaRemover.style.display = '';
                            salaParaRemover.style.visibility = '';
                            salaParaRemover.removeAttribute('data-professor');
                            salaParaRemover.removeAttribute('data-aula');
                            salaParaRemover.removeAttribute('data-horario');
                            salaParaRemover.removeAttribute('data-dia');
                            salaParaRemover.removeAttribute('data-semestre');
                            $(salaParaRemover).popover('dispose');
                        }
                        // Atualiza contadores e renderização
                        atualizarContadoresSalas();
                        renderizarSlots();
                        // Atualiza o modal se estiver aberto
                        if (modalSalasSlot && $(modalSalasSlot).hasClass('show')) {
                            // Pegue as salas restantes APÓS a remoção do DOM
                            const salasRestantesNoSlot = slotOrigem ? Array.from(slotOrigem.querySelectorAll('.drag-sala')) : [];
                            if (salasRestantesNoSlot.length > 0) {
                                abrirModalSalasSlot(salasRestantesNoSlot, slotOrigem.id);
                                return;
                            } else {
                                const conteudoSalasSlotDiv = document.getElementById('conteudoSalasSlot');
                                conteudoSalasSlotDiv.innerHTML = '<p class="text-center">Nenhuma sala restante neste slot.</p>';
                                $(modalSalasSlot).modal('hide');
                            }
                        }
                        alert('Sala removida com sucesso!');
                    } else {
                        alert('Erro ao remover sala: ' + (response ? response.message : 'Resposta inválida do servidor'));
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error('Erro no AJAX de remoção:', textStatus, errorThrown, jqXHR);
                    alert('Erro ao comunicar com o servidor para remover sala.');
                }
            });
        }
        // --- End Centralized Room Deletion Logic ---

        // Evento para remover sala pelo popover (para slots com 1 sala)
        $(document).on('click', '.remover-sala', function(e) {
            console.log('Clique (click) no remover-sala detectado');
            e.preventDefault();
            e.stopPropagation();
            
            // Encontrar a sala associada ao popover
            const popoverElement = $(this).closest('.popover');
            const popoverId = popoverElement.attr('id');
            const salaParaRemover = document.querySelector(`[aria-describedby="${popoverId}"]`);
            
            console.log('salaParaRemover:', salaParaRemover);
            if (!salaParaRemover) {
                console.error('Não foi possível encontrar a sala para remover.');
                return;
            }
            
            const slotOrigem = salaParaRemover.parentElement;
            console.log('slotOrigem:', slotOrigem);
            if (!slotOrigem || !slotOrigem.classList.contains('slot')) {
                console.error('slotOrigem está undefined ou não é um slot válido!', slotOrigem);
                alert('Erro interno: não foi possível identificar o slot de origem.');
                return;
            }
            
            if (!confirm('Tem certeza que deseja remover esta sala deste slot?')) {
                $(salaParaRemover).popover('hide');
                return;
            }
            
            handleRoomDeletion(salaParaRemover, slotOrigem);
        });

        // Evento para remover sala do slot pelo modal (para slots com >1 sala)
        $(document).on('click', '.remover-sala-slot', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('--- Remove sala from slot button (modal) clicked ---');
            
            const salaId = $(this).data('salaid');
            const sala = document.getElementById(salaId);
            
            if (!sala) {
                console.error('Remove handler (modal): Sala element not found for ID:', salaId);
                return;
            }

            // Confirm deletion with the user
            if (!confirm('Tem certeza que deseja remover esta sala deste slot?')) {
                return;
            }

            const slotOrigem = sala.parentElement; // Obter o slot de origem
            const modalSalasSlot = $('#modalSalasSlot'); // Get the modal element

            // Call the centralized deletion function, passing the modal element
            handleRoomDeletion(sala, slotOrigem, modalSalasSlot);
        });

        // Também chame renderizarSlots ao abrir o modal do mapa
        $('#modalMapa').on('shown.bs.modal', function() {
            renderizarSlots();
        });

        // JavaScript para a seção de agendamento (tabela)
        $(document).ready(function() {
            // Popula o dropdown de slots na seção de agendamento
            const selectSlotAgendamento = $('#selectSlotAgendamento');
            const slotsDisponiveis = document.querySelectorAll('#modalMapa .slot'); // Pega todos os slots, de ambas as plantas

            slotsDisponiveis.forEach(slot => {
                const optionText = slot.id + (slot.textContent.trim() ? ' (' + slot.textContent.trim() + ')' : '');
                // Prevent adding the same slot multiple times if rooms are dropped there on load
                 if (!selectSlotAgendamento.find('option[value="' + slot.id + '"]').length) {
                    selectSlotAgendamento.append($('<option>').val(slot.id).text(optionText));
                 }
            });

            // Adiciona listener de clique às células da tabela de horários
            $('#tabelaAgendamento .slot-horario').on('click', function() {
                const cell = $(this);
                const slotId = $('#selectSlotAgendamento').val();
                const dia = cell.data('dia');
                const horario = cell.data('horario');

                if (!slotId) {
                    alert('Por favor, selecione uma sala (slot) primeiro.');
                    return;
                }

                // Lógica de marcação/desmarcação
                if (cell.text() === 'X') {
                    cell.text(''); // Desmarcar
                    cell.removeClass('bg-primary text-white'); // Remover estilo de marcado
                    // TODO: Implementar lógica para remover agendamento salvo
                } else {
                    cell.text('X'); // Marcar
                    cell.addClass('bg-primary text-white'); // Adicionar estilo de marcado
                    // TODO: Implementar lógica para salvar agendamento (slotId, dia, horario)
                }
            });
        });

        // --- Conflict Detection ---
        // ... existing code ...

        // Função para atualizar os contadores
        function atualizarContadores() {
            // Conta salas disponíveis no painel
            const disponiveis = document.querySelectorAll('#painelSalas .drag-sala').length;
            // Conta salas ocupadas nos slots visíveis
            let ocupadas = 0;
            document.querySelectorAll('#modalMapa .slot').forEach(slot => {
                if (slot.style.display !== 'none') {
                    ocupadas += slot.querySelectorAll('.drag-sala').length;
                }
            });
            document.getElementById('numDisponiveis').textContent = Math.max(0, disponiveis);
            document.getElementById('numOcupadas').textContent = Math.max(0, ocupadas);
        }

        // Chamar a função quando a página carregar
        document.addEventListener('DOMContentLoaded', function() {
            atualizarContadores();
        });

        // Atualizar contadores após operações de drag & drop
      function handleDrop(sala, slot) {
    const slotId = slot.id;
    const salaId = sala.id;
    // Pegue os atributos da sala
    const professor = sala.getAttribute('data-professor') || '';
    const aula = sala.getAttribute('data-aula') || '';
    const horario = sala.getAttribute('data-horario') || '';
    const dia = sala.getAttribute('data-dia') || '';
    const semestre = sala.getAttribute('data-semestre') || '';

    // Verificar conflitos no frontend antes de enviar
    if (verificarConflitoFrontend(slotId, horario, dia, salaId)) {
        alert('⚠️ CONFLITO DETECTADO!\n\nJá existe uma turma alocada no mesmo horário e dia nesta sala.\n\nPor favor, escolha um horário ou dia diferente.');
        return;
    }

    // Verificar interstício no frontend antes de enviar (async)
    verificarIntersticio(professor, horario, dia).then(hasInterstice => {
        if (hasInterstice) {
            alert('⚠️ VIOLAÇÃO DE INTERSTÍCIO!\n\nO professor não pode dar a primeira aula do dia pois deu a última aula do dia anterior.\n\nRespeite o período de interstício entre aulas.');
            return;
        }
        
        // Continuar com o salvamento se não há interstício
        continuarComSalvamento();
    });
    
    function continuarComSalvamento() {
        fetch('index.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=save_assignment&slot_id=${encodeURIComponent(slotId)}&room_id=${encodeURIComponent(salaId)}&professor=${encodeURIComponent(professor)}&aula=${encodeURIComponent(aula)}&horario=${encodeURIComponent(horario)}&dia=${encodeURIComponent(dia)}&semestre=${encodeURIComponent(semestre)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Alocação salva com sucesso');
                atualizarContadores();
                // Mostrar mensagem de sucesso
                alert('✅ ' + data.message);
            } else {
                console.error('Erro ao salvar alocação:', data.message);
                // Mostrar mensagem de erro/conflito
                alert('❌ ' + data.message);
            }
        })
        .catch(error => {
            console.error('Erro:', error);
            alert('❌ Erro ao salvar alocação. Tente novamente.');
        });
    }
}

     
        function saveAssignment(slotId, roomId) {
            const slot = document.getElementById(slotId);
            const professor = slot.querySelector('.professor')?.value || '';
            const aula = slot.querySelector('.aula')?.value || '';
            const horario = slot.querySelector('.horario')?.value || '';
            const dia = slot.querySelector('.dia')?.value || '';
            const semestre = slot.querySelector('.semestre')?.value || '';

            fetch('index.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=save_assignment&slot_id=${slotId}&room_id=${roomId}&professor=${encodeURIComponent(professor)}&aula=${encodeURIComponent(aula)}&horario=${encodeURIComponent(horario)}&dia=${encodeURIComponent(dia)}&semestre=${encodeURIComponent(semestre)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Alocação salva com sucesso');
                } else {
                    console.error('Erro ao salvar alocação:', data.error);
                }
            })
            .catch(error => {
                console.error('Erro ao salvar alocação:', error);
            });
        }

        // Atualizar a função de restaurar alocações
        
        Object.entries(savedAssignments).forEach(([slotId, data]) => {
            const slot = document.getElementById(slotId);
            if (slot) {
                const room = document.getElementById(data.room_id);
                if (room) {
                    slot.appendChild(room);
                    room.classList.add('assigned');
                    
                    // Restaurar valores dos campos de edição
                    if (data.professor) slot.querySelector('.professor').value = data.professor;
                    if (data.aula) slot.querySelector('.aula').value = data.aula;
                    if (data.horario) slot.querySelector('.horario').value = data.horario;
                    if (data.dia) slot.querySelector('.dia').value = data.dia;
                    if (data.semestre) slot.querySelector('.semestre').value = data.semestre;
                }
            }
        });

        // Corrigir texto dos contadores
        // Substitua onde aparece 'Horários disponíveis' e 'Horários ocupados' por 'Turmas' e 'Salas ocupadas'
        document.getElementById('numDisponiveis').parentElement.querySelector('span').textContent = 'Turmas:';
        document.getElementById('numOcupadas').parentElement.querySelector('span').textContent = 'Salas ocupadas:';

        // --- Sistema de Verificação de Conflitos e Interstício ---
        
        // Função para verificar interstício (professor não pode dar primeira aula do dia seguinte se deu última aula do dia anterior)
        function verificarIntersticio(professor, horario, dia) {
            if (!professor || !horario || !dia) return Promise.resolve(false);
            
            // Converter data para objeto Date
            const dataAtual = new Date(dia);
            const dataAnterior = new Date(dataAtual);
            dataAnterior.setDate(dataAnterior.getDate() - 1);
            
            // Formatar data anterior para YYYY-MM-DD
            const dataAnteriorStr = dataAnterior.toISOString().split('T')[0];
            
            // Definir horários de primeira e última aula por turno
            const horariosPrimeiraAula = ['07:00-08:50', '08:00-09:40', '19:00-20:40'];
            const horariosUltimaAula = ['10:50-12:30', '09:50-11:30', '20:50-22:30'];
            
            // Verificar se é primeira aula do dia
            const ehPrimeiraAula = horariosPrimeiraAula.includes(horario);
            
            if (ehPrimeiraAula) {
                // Verificar se o professor deu última aula do dia anterior
                return verificarProfessorUltimaAulaDiaAnterior(professor, dataAnteriorStr, horariosUltimaAula);
            }
            
            return Promise.resolve(false); // Não é primeira aula, não há problema de interstício
        }
        
        // Função auxiliar para verificar se professor deu última aula do dia anterior
        function verificarProfessorUltimaAulaDiaAnterior(professor, dataAnterior, horariosUltimaAula) {
            // Fazer consulta AJAX ao servidor para verificar interstício
            return new Promise((resolve) => {
                fetch('index.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=check_interstice&professor=${encodeURIComponent(professor)}&dia=${encodeURIComponent(dataAnterior)}`
                })
                .then(response => response.json())
                .then(data => {
                    resolve(data.has_interstice || false);
                })
                .catch(error => {
                    console.error('Erro ao verificar interstício:', error);
                    resolve(false); // Em caso de erro, não bloquear
                });
            });
        }
        
        // Função para verificar conflitos no frontend
        function verificarConflitoFrontend(slotId, horario, dia, salaId) {
            const slot = document.getElementById(slotId);
            if (!slot) return false;
            
            // Verificar se já existe uma turma alocada no mesmo horário e dia
            const turmasNoSlot = slot.querySelectorAll('.drag-sala');
            let conflitoDetectado = false;
            
            for (let turma of turmasNoSlot) {
                const turmaHorario = turma.getAttribute('data-horario') || '';
                const turmaDia = turma.getAttribute('data-dia') || '';
                const turmaId = turma.id;
                
                // Se não é a mesma turma e tem o mesmo horário e dia
                if (turmaId !== salaId && turmaHorario === horario && turmaDia === dia) {
                    conflitoDetectado = true;
                    // Aplicar estilo de conflito
                    turma.classList.add('conflict');
                    slot.classList.add('conflict-zone');
                } else {
                    // Remover estilo de conflito se não há conflito
                    turma.classList.remove('conflict');
                }
            }
            
            // Remover estilo de conflito do slot se não há conflitos
            if (!conflitoDetectado) {
                slot.classList.remove('conflict-zone');
            }
            
            return conflitoDetectado;
        }
        
        // --- Funcionalidade de Duplicação de Turmas ---
        
        // Event listener para o botão "Duplicar para outros dias"
        $(document).on('click', '#btnDuplicarDias', function() {
            if (!salaEditando) {
                alert('Nenhuma sala selecionada para duplicar.');
                return;
            }
            
            // Preencher o modal de duplicação com os dados da sala atual
            const turma = salaEditando.textContent.trim();
            const professor = salaEditando.getAttribute('data-professor') || '';
            const aula = salaEditando.getAttribute('data-aula') || '';
            const horario = salaEditando.getAttribute('data-horario') || '';
            const semestre = salaEditando.getAttribute('data-semestre') || '';
            const sala = salaEditando.parentElement.id;
            
            $('#turmaDuplicar').text(turma);
            $('#horarioDuplicar').text(horario);
            $('#semestreDuplicar').text(semestre);
            $('#salaDuplicar').text(sala);
            
            // Definir data de início como hoje
            const hoje = new Date();
            $('#dataInicioDuplicar').val(hoje.toISOString().split('T')[0]);
            $('#dataInicioDuplicar').attr('min', hoje.toISOString().split('T')[0]);
            
            // Definir data de fim como 4 semanas à frente
            const dataFim = new Date(hoje);
            dataFim.setDate(hoje.getDate() + 28); // 4 semanas
            $('#dataFimDuplicar').val(dataFim.toISOString().split('T')[0]);
            $('#dataFimDuplicar').attr('min', hoje.toISOString().split('T')[0]);
            
            // Limpar checkboxes
            $('input[type="checkbox"]').prop('checked', false);
            
            // Esconder prévia e botão de confirmação
            $('#previewAlocacoes').hide();
            $('#btnConfirmarDuplicacao').hide();
            $('#btnGerarPreview').show();
            
            // Fechar modal de edição e abrir modal de duplicação
            $('#modalEditarSala').modal('hide');
            $('#modalDuplicarDias').modal('show');
        });
        
        // Event listener para gerar prévia das alocações
        $(document).on('click', '#btnGerarPreview', function() {
            const diasSelecionados = [];
            $('input[type="checkbox"]:checked').each(function() {
                diasSelecionados.push($(this).val());
            });
            
            if (diasSelecionados.length === 0) {
                alert('Por favor, selecione pelo menos um dia da semana.');
                return;
            }
            
            const dataInicio = $('#dataInicioDuplicar').val();
            const dataFim = $('#dataFimDuplicar').val();
            
            if (!dataInicio || !dataFim) {
                alert('Por favor, selecione as datas de início e fim.');
                return;
            }
            
            if (new Date(dataFim) < new Date(dataInicio)) {
                alert('A data de fim deve ser posterior à data de início.');
                return;
            }
            
            // Gerar datas para os dias selecionados no período especificado
            const datas = gerarDatasParaPeriodo(diasSelecionados, dataInicio, dataFim);
            
            if (datas.length === 0) {
                alert('Nenhuma data válida foi gerada para o período selecionado.');
                return;
            }
            
            // Gerar prévia das alocações
            gerarPreviewAlocacoes(diasSelecionados, datas);
        });
        
        // Função para gerar prévia das alocações
        function gerarPreviewAlocacoes(diasSemana, datas) {
            const tbody = $('#tabelaPreviewAlocacoes tbody');
            tbody.empty();
            
            // Atualizar contador total
            $('#totalAlocacoes').text(datas.length);
            
            const mapeamentoDias = {
                'segunda': 'Segunda-feira',
                'terca': 'Terça-feira',
                'quarta': 'Quarta-feira',
                'quinta': 'Quinta-feira',
                'sexta': 'Sexta-feira'
            };
            
            datas.forEach((data, index) => {
                const diaSemana = diasSemana[index % diasSemana.length];
                const nomeDia = mapeamentoDias[diaSemana];
                const dataFormatada = new Date(data).toLocaleDateString('pt-BR');
                
                const row = `
                    <tr data-index="${index}" data-data="${data}">
                        <td>
                            <input type="date" class="form-control form-control-sm" value="${data}" 
                                   onchange="atualizarDataAlocacao(${index}, this.value)">
                        </td>
                        <td>
                            <span class="badge badge-info">${nomeDia}</span>
                        </td>
                        <td>
                            <select class="form-control form-control-sm w-100 aula-select" data-index="${index}">
                                <option value="">-- Aula --</option>
                            </select>
                        </td>
                        <td>
                            <select class="form-control form-control-sm w-100 professor-select" data-index="${index}">
                                <option value="">-- Professor --</option>
                            </select>
                        </td>
                        <td>
                            <select class="form-control form-control-sm w-100" onchange="atualizarHorarioAlocacao(${index}, this.value)">
                                <option value="">-- Selecione --</option>
                                <!-- ADS -->
                                <option value="19:00-20:40">19h às 20:40</option>
                                <option value="20:50-22:30">20:50 às 22:30</option>
                                <!-- GTI -->
                                <option value="08:00-09:40">08h às 9:40</option>
                                <option value="09:50-11:30">09:50 às 11:30</option>
                                <!-- AMS -->
                                <option value="07:00-08:50">07h às 8:50</option>
                                <option value="08:50-10:50">08:50 às 10:50</option>
                                <option value="10:50-12:30">10:50 às 12:30</option>
                            </select>
                        </td>
                        <td>
                            <button type="button" class="btn btn-danger btn-sm" onclick="removerAlocacao(${index})">
                                Remover
                            </button>
                        </td>
                    </tr>
                `;
                tbody.append(row);
            });

            // Listeners dinâmicos para semestre/aula/professor
            $('.semestre-select').on('change', function() {
                const index = $(this).data('index');
                const semestre = $(this).val();
                const aulaSelect = $(`.aula-select[data-index='${index}']`);
                const professorSelect = $(`.professor-select[data-index='${index}']`);
                aulaSelect.empty().append('<option value="">-- Aula --</option>');
                professorSelect.empty().append('<option value="">-- Professor --</option>');
                if (semestre && semestreDisciplinas[semestre]) {
                    semestreDisciplinas[semestre].forEach(item => {
                        aulaSelect.append($('<option>').val(item.disciplina).text(item.disciplina));
                    });
                }
            });
            $('.aula-select').on('change', function() {
                const index = $(this).data('index');
                const semestre = $(`.semestre-select[data-index='${index}']`).val();
                const aula = $(this).val();
                const professorSelect = $(`.professor-select[data-index='${index}']`);
                professorSelect.empty().append('<option value="">-- Professor --</option>');
                if (semestre && aula && semestreDisciplinas[semestre]) {
                    const found = semestreDisciplinas[semestre].find(item => item.disciplina === aula);
                    if (found) {
                        professorSelect.append($('<option>').val(found.professor).text(found.professor));
                    }
                }
            });
            
            // Mostrar prévia e botão de confirmação
            $('#previewAlocacoes').show();
            $('#btnConfirmarDuplicacao').show();
            $('#btnGerarPreview').hide();
        }
        
        // Funções para atualizar dados das alocações
        function atualizarDataAlocacao(index, novaData) {
            $(`tr[data-index="${index}"]`).attr('data-data', novaData);
        }
        
        function atualizarProfessorAlocacao(index, novoProfessor) {
            $(`tr[data-index="${index}"]`).attr('data-professor', novoProfessor);
        }
        
        function atualizarAulaAlocacao(index, novaAula) {
            $(`tr[data-index="${index}"]`).attr('data-aula', novaAula);
        }
        
        function atualizarHorarioAlocacao(index, novoHorario) {
            $(`tr[data-index="${index}"]`).attr('data-horario', novoHorario);
        }
        
        function removerAlocacao(index) {
            $(`tr[data-index="${index}"]`).remove();
            
            // Se não há mais alocações, esconder prévia
            if ($('#tabelaPreviewAlocacoes tbody tr').length === 0) {
                $('#previewAlocacoes').hide();
                $('#btnConfirmarDuplicacao').hide();
                $('#btnGerarPreview').show();
            }
        }
        
        // Event listener para confirmar duplicação
        $(document).on('click', '#btnConfirmarDuplicacao', function() {
            const alocacoes = [];
            $('#tabelaPreviewAlocacoes tbody tr').each(function() {
                const index = $(this).data('index');
                const data = $(this).data('data');
                const semestre = $(this).find('.semestre-select').val();
                const aula = $(this).find('.aula-select').val();
                const professor = $(this).find('.professor-select').val();
                const horario = $(this).find('select').last().val();
                if (data && semestre && aula && professor && horario) {
                    alocacoes.push({
                        data: data,
                        semestre: semestre,
                        aula: aula,
                        professor: professor,
                        horario: horario
                    });
                }
            });
            if (alocacoes.length === 0) {
                alert('Por favor, preencha todos os campos de cada alocação.');
                return;
            }
            const confirmacao = confirm(`Deseja criar ${alocacoes.length} alocações para a turma ${salaEditando.textContent.trim()}?`);
            if (confirmacao) {
                duplicarTurmaParaDatas(alocacoes);
            }
        });
        
        // --- Fim da Funcionalidade de Duplicação de Turmas ---

        // Função para duplicar a turma para as datas especificadas
        function duplicarTurmaParaDatas(alocacoes) {
            const slotId = salaEditando.parentElement.id;
            const roomId = salaEditando.id;
            let sucessos = 0;
            let erros = 0;
            let total = alocacoes.length;
            const promises = alocacoes.map(alocacao => {
                return $.ajax({
                    url: window.location.href,
                    method: 'POST',
                    data: {
                        action: 'duplicate_room',
                        slot_id: slotId,
                        room_id: roomId,
                        professor: alocacao.professor,
                        aula: alocacao.aula,
                        horario: alocacao.horario,
                        dia: alocacao.data,
                        semestre: alocacao.semestre
                    },
                    dataType: 'json'
                });
            });
            Promise.all(promises).then(responses => {
                responses.forEach((response, index) => {
                    if (response && response.success) {
                        sucessos++;
                    } else {
                        erros++;
                        console.error(`Erro ao duplicar para ${alocacoes[index].data}:`, response ? response.message : 'Erro desconhecido');
                    }
                });
                let mensagem = `Duplicação concluída!\n\nSucessos: ${sucessos}\nErros: ${erros}`;
                if (erros > 0) {
                    mensagem += '\n\nAlgumas alocações não puderam ser criadas devido a conflitos de horário ou sala.';
                }
                alert(mensagem);
                $('#modalDuplicarDias').modal('hide');
                location.reload();
            }).catch(error => {
                console.error('Erro durante duplicação:', error);
                alert('Erro durante a duplicação. Por favor, tente novamente.');
            });
        }

        // Função para gerar datas baseadas nos dias da semana selecionados para um período específico
        function gerarDatasParaPeriodo(diasSemana, dataInicio, dataFim) {
            const datas = [];
            const dataInicioObj = new Date(dataInicio);
            const dataFimObj = new Date(dataFim);
            const mapeamentoDias = {
                'segunda': 1,
                'terca': 2,
                'quarta': 3,
                'quinta': 4,
                'sexta': 5
            };
            
            // Iterar por cada dia no período
            const dataAtual = new Date(dataInicioObj);
            while (dataAtual <= dataFimObj) {
                const diaSemana = dataAtual.getDay();
                
                // Verificar se o dia atual corresponde a algum dos dias selecionados
                diasSemana.forEach(dia => {
                    const diaSelecionado = mapeamentoDias[dia];
                    if (diaSelecionado && diaSemana === diaSelecionado) {
                        const dataFormatada = dataAtual.toISOString().split('T')[0];
                        datas.push(dataFormatada);
                    }
                });
                
                // Avançar para o próximo dia
                dataAtual.setDate(dataAtual.getDate() + 1);
            }
            
            return datas.sort();
        }

        // Função para gerar datas baseadas nos dias da semana selecionados (mantida para compatibilidade)
        function gerarDatasParaDias(diasSemana, dataInicio, numSemanas) {
            const datas = [];
            const dataInicioObj = new Date(dataInicio);
            const mapeamentoDias = {
                'segunda': 1,
                'terca': 2,
                'quarta': 3,
                'quinta': 4,
                'sexta': 5
            };
            for (let semana = 0; semana < numSemanas; semana++) {
                diasSemana.forEach(dia => {
                    const diaSemana = mapeamentoDias[dia];
                    if (diaSemana) {
                        const data = new Date(dataInicioObj);
                        const diaAtual = data.getDay();
                        const diasParaAdicionar = (diaSemana - diaAtual + 7) % 7 + (semana * 7);
                        data.setDate(dataInicioObj.getDate() + diasParaAdicionar);
                        const dataFormatada = data.toISOString().split('T')[0];
                        datas.push(dataFormatada);
                    }
                });
            }
            return datas.sort();
        }
    </script>
</body>
</html>