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

// Handle CRUD operations
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST["action"] ?? '';
    $response = ["success" => false, "message" => ""];
    
    try {
        switch ($action) {
            case 'create_course':
                $name = $_POST["name"] ?? '';
                $description = $_POST["description"] ?? '';
                
                $sql = "INSERT INTO courses (name, description) VALUES (?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $name, $description);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Curso criado com sucesso!";
                } else {
                    throw new Exception("Erro ao criar curso: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'create_professor':
                $name = $_POST["name"] ?? '';
                $email = $_POST["email"] ?? '';
                $phone = $_POST["phone"] ?? '';
                
                $sql = "INSERT INTO professors (name, email, phone) VALUES (?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sss", $name, $email, $phone);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Professor criado com sucesso!";
                } else {
                    throw new Exception("Erro ao criar professor: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'create_discipline':
                $name = $_POST["name"] ?? '';
                $course_id = $_POST["course_id"] ?? '';
                $semester = $_POST["semester"] ?? '';
                $workload = $_POST["workload"] ?? '';
                
                $sql = "INSERT INTO disciplines (name, course_id, semester, workload) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssss", $name, $course_id, $semester, $workload);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Disciplina criada com sucesso!";
                } else {
                    throw new Exception("Erro ao criar disciplina: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'create_schedule':
                $start_time = $_POST["start_time"] ?? '';
                $end_time = $_POST["end_time"] ?? '';
                $shift = $_POST["shift"] ?? '';
                
                $sql = "INSERT INTO schedules (start_time, end_time, shift) VALUES (?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sss", $start_time, $end_time, $shift);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Horário criado com sucesso!";
                } else {
                    throw new Exception("Erro ao criar horário: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'assign_professor_discipline':
                $professor_id = $_POST["professor_id"] ?? '';
                $discipline_id = $_POST["discipline_id"] ?? '';
                
                $sql = "INSERT INTO professor_disciplines (professor_id, discipline_id) VALUES (?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $professor_id, $discipline_id);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Professor vinculado à disciplina com sucesso!";
                } else {
                    throw new Exception("Erro ao vincular professor: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'update_course':
                $id = $_POST["id"] ?? '';
                $name = $_POST["name"] ?? '';
                $description = $_POST["description"] ?? '';
                
                $sql = "UPDATE courses SET name = ?, description = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sss", $name, $description, $id);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Curso atualizado com sucesso!";
                } else {
                    throw new Exception("Erro ao atualizar curso: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'update_professor':
                $id = $_POST["id"] ?? '';
                $name = $_POST["name"] ?? '';
                $email = $_POST["email"] ?? '';
                $phone = $_POST["phone"] ?? '';
                
                $sql = "UPDATE professors SET name = ?, email = ?, phone = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssss", $name, $email, $phone, $id);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Professor atualizado com sucesso!";
                } else {
                    throw new Exception("Erro ao atualizar professor: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'update_discipline':
                $id = $_POST["id"] ?? '';
                $name = $_POST["name"] ?? '';
                $course_id = $_POST["course_id"] ?? '';
                $semester = $_POST["semester"] ?? '';
                $workload = $_POST["workload"] ?? '';
                
                $sql = "UPDATE disciplines SET name = ?, course_id = ?, semester = ?, workload = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssss", $name, $course_id, $semester, $workload, $id);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Disciplina atualizada com sucesso!";
                } else {
                    throw new Exception("Erro ao atualizar disciplina: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'update_schedule':
                $id = $_POST["id"] ?? '';
                $start_time = $_POST["start_time"] ?? '';
                $end_time = $_POST["end_time"] ?? '';
                $shift = $_POST["shift"] ?? '';
                
                $sql = "UPDATE schedules SET start_time = ?, end_time = ?, shift = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssss", $start_time, $end_time, $shift, $id);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Horário atualizado com sucesso!";
                } else {
                    throw new Exception("Erro ao atualizar horário: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'delete_course':
                $id = $_POST["id"] ?? '';
                
                $sql = "DELETE FROM courses WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $id);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Curso excluído com sucesso!";
                } else {
                    throw new Exception("Erro ao excluir curso: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'delete_professor':
                $id = $_POST["id"] ?? '';
                
                $sql = "DELETE FROM professors WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $id);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Professor excluído com sucesso!";
                } else {
                    throw new Exception("Erro ao excluir professor: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'delete_discipline':
                $id = $_POST["id"] ?? '';
                
                $sql = "DELETE FROM disciplines WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $id);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Disciplina excluída com sucesso!";
                } else {
                    throw new Exception("Erro ao excluir disciplina: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'delete_schedule':
                $id = $_POST["id"] ?? '';
                
                $sql = "DELETE FROM schedules WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $id);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Horário excluído com sucesso!";
                } else {
                    throw new Exception("Erro ao excluir horário: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'delete_assignment':
                $id = $_POST["id"] ?? '';
                
                $sql = "DELETE FROM professor_disciplines WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $id);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Vinculação excluída com sucesso!";
                } else {
                    throw new Exception("Erro ao excluir vinculação: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'create_class':
                $name = $_POST["name"] ?? '';
                $course_id = $_POST["course_id"] ?? '';
                $semester = $_POST["semester"] ?? '';
                $shift = $_POST["shift"] ?? '';
                $max_students = $_POST["max_students"] ?? '';
                $description = $_POST["description"] ?? '';
                
                $sql = "INSERT INTO classes (name, course_id, semester, shift, max_students, description) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssss", $name, $course_id, $semester, $shift, $max_students, $description);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Turma criada com sucesso!";
                } else {
                    throw new Exception("Erro ao criar turma: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'update_class':
                $id = $_POST["id"] ?? '';
                $name = $_POST["name"] ?? '';
                $course_id = $_POST["course_id"] ?? '';
                $semester = $_POST["semester"] ?? '';
                $shift = $_POST["shift"] ?? '';
                $max_students = $_POST["max_students"] ?? '';
                $description = $_POST["description"] ?? '';
                
                $sql = "UPDATE classes SET name = ?, course_id = ?, semester = ?, shift = ?, max_students = ?, description = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssssss", $name, $course_id, $semester, $shift, $max_students, $description, $id);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Turma atualizada com sucesso!";
                } else {
                    throw new Exception("Erro ao atualizar turma: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'delete_class':
                $id = $_POST["id"] ?? '';
                
                $sql = "DELETE FROM classes WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $id);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Turma excluída com sucesso!";
                } else {
                    throw new Exception("Erro ao excluir turma: " . $stmt->error);
                }
                $stmt->close();
                break;
                
            case 'create_course_assignment':
                $course_id = $_POST["course_id"] ?? '';
                $discipline_ids = $_POST["discipline_ids"] ?? [];
                $professor_ids = $_POST["professor_ids"] ?? [];
                $schedule_ids = $_POST["schedule_ids"] ?? [];
                $days_of_week = $_POST["days_of_week"] ?? [];
                $room_id = $_POST["room_id"] ?? '';
                
                $success_count = 0;
                $error_count = 0;
                
                foreach ($discipline_ids as $discipline_id) {
                    foreach ($professor_ids as $professor_id) {
                        foreach ($schedule_ids as $schedule_id) {
                            foreach ($days_of_week as $day) {
                                $sql = "INSERT INTO course_assignments (course_id, discipline_id, professor_id, schedule_id, day_of_week, room_id) VALUES (?, ?, ?, ?, ?, ?)";
                                $stmt = $conn->prepare($sql);
                                $stmt->bind_param("ssssss", $course_id, $discipline_id, $professor_id, $schedule_id, $day, $room_id);
                                
                                if ($stmt->execute()) {
                                    $success_count++;
                                } else {
                                    $error_count++;
                                }
                                $stmt->close();
                            }
                        }
                    }
                }
                
                if ($error_count == 0) {
                    $response["success"] = true;
                    $response["message"] = "Vinculações criadas com sucesso! Total: " . $success_count;
                } else {
                    $response["success"] = false;
                    $response["message"] = "Algumas vinculações falharam. Sucessos: " . $success_count . ", Erros: " . $error_count;
                }
                break;
                
            case 'delete_course_assignment':
                $id = $_POST["id"] ?? '';
                
                $sql = "DELETE FROM course_assignments WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $id);
                
                if ($stmt->execute()) {
                    $response["success"] = true;
                    $response["message"] = "Vinculação excluída com sucesso!";
                } else {
                    throw new Exception("Erro ao excluir vinculação: " . $stmt->error);
                }
                $stmt->close();
                break;
        }
    } catch (Exception $e) {
        $response["message"] = $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}

// Fetch data for display
$courses = [];
$professors = [];
$disciplines = [];
$schedules = [];
$classes = [];

// Get courses
$sql = "SELECT * FROM courses ORDER BY name";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $courses[] = $row;
    }
}

// Get professors
$sql = "SELECT * FROM professors ORDER BY name";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $professors[] = $row;
    }
}

// Get disciplines with course names
$sql = "SELECT d.*, c.name as course_name FROM disciplines d 
        LEFT JOIN courses c ON d.course_id = c.id 
        ORDER BY c.name, d.semester, d.name";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $disciplines[] = $row;
    }
}

// Get schedules
$sql = "SELECT * FROM schedules ORDER BY start_time";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $schedules[] = $row;
    }
}

// Get professor-discipline assignments
$sql = "SELECT pd.*, p.name as professor_name, d.name as discipline_name, c.name as course_name 
        FROM professor_disciplines pd
        LEFT JOIN professors p ON pd.professor_id = p.id
        LEFT JOIN disciplines d ON pd.discipline_id = d.id
        LEFT JOIN courses c ON d.course_id = c.id
        ORDER BY p.name, d.name";
$result = $conn->query($sql);
$professor_disciplines = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $professor_disciplines[] = $row;
    }
}

// Get classes with course names
$sql = "SELECT c.*, co.name as course_name FROM classes c 
        LEFT JOIN courses co ON c.course_id = co.id 
        ORDER BY co.name, c.semester, c.name";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $classes[] = $row;
    }
}

// Get course assignments with all related data
$sql = "SELECT ca.*, 
               co.name as course_name,
               d.name as discipline_name,
               p.name as professor_name,
               s.start_time, s.end_time, s.shift
        FROM course_assignments ca
        LEFT JOIN courses co ON ca.course_id = co.id
        LEFT JOIN disciplines d ON ca.discipline_id = d.id
        LEFT JOIN professors p ON ca.professor_id = p.id
        LEFT JOIN schedules s ON ca.schedule_id = s.id
        ORDER BY co.name, d.name, p.name";
$result = $conn->query($sql);
$course_assignments = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $course_assignments[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administração - Emsala</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            border: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 8px;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);
            border: none;
            border-radius: 8px;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #ff416c 0%, #ff4b2b 100%);
            border: none;
            border-radius: 8px;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            border: none;
            border-radius: 8px;
        }
        
        .table {
            border-radius: 10px;
            overflow: hidden;
        }
        
        .table thead th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
        }
        
        .modal-content {
            border-radius: 15px;
            border: none;
        }
        
        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0;
        }
        
        .form-control {
            border-radius: 8px;
            border: 1px solid #e0e0e0;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .nav-tabs .nav-link {
            border-radius: 8px 8px 0 0;
            border: none;
            color: #667eea;
        }
        
        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .back-button {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1000;
        }
        
        /* Estilos para impressão da grade */
        @media print {
            body * {
                visibility: hidden;
            }
            .printable-grade, .printable-grade * {
                visibility: visible;
            }
            .printable-grade {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            .grade-table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
            }
            .grade-table th, .grade-table td {
                border: 1px solid #000;
                padding: 8px;
                text-align: center;
            }
            .grade-table th {
                background-color: #f0f0f0;
                font-weight: bold;
            }
            .semester-column {
                background-color: #e8f4fd;
                font-weight: bold;
            }
            
        }
        
        .grade-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 14px;
        }
        .grade-table th, .grade-table td {
            border: 1px solid #ddd;
            padding: 10px 8px;
            text-align: left;
            vertical-align: top;
        }
        .grade-table th {
            background-color: #f8f9fa;
            font-weight: bold;
            text-align: center;
        }
        .grade-table td:first-child {
            font-weight: bold;
            background-color: #f8f9fa;
        }
        .grade-table td:nth-child(2) {
            text-align: center;
            background-color: #e3f2fd;
            font-weight: bold;
        }
        .grade-table td:nth-child(3) {
            text-align: center;
        }
        .grade-table td:nth-child(4) {
            text-align: center;
        }
        .grade-table td:nth-child(5) {
            text-align: center;
        }
        .grade-table td:nth-child(6) {
            text-align: center;
        }
        .grade-table td:nth-child(7) {
            text-align: center;
        }
        
    </style>
</head>
<body>
    <!-- Back Button -->
    <a href="index.php" class="btn btn-primary back-button">
        <i class="fas fa-arrow-left"></i> Voltar
    </a>

    <!-- Header -->
    <div class="admin-header">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center">
                    <h1><i class="fas fa-cogs"></i> Painel de Administração</h1>
                    <p class="lead">Gerencie cursos, professores, disciplinas e horários</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Navigation Tabs -->
        <ul class="nav nav-tabs mb-4" id="adminTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="courses-tab" data-bs-toggle="tab" data-bs-target="#courses" type="button" role="tab">
                    <i class="fas fa-graduation-cap"></i> Cursos
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="professors-tab" data-bs-toggle="tab" data-bs-target="#professors" type="button" role="tab">
                    <i class="fas fa-chalkboard-teacher"></i> Professores
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="disciplines-tab" data-bs-toggle="tab" data-bs-target="#disciplines" type="button" role="tab">
                    <i class="fas fa-book"></i> Disciplinas
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="schedules-tab" data-bs-toggle="tab" data-bs-target="#schedules" type="button" role="tab">
                    <i class="fas fa-clock"></i> Horários
                </button>
            </li>
                        <li class="nav-item" role="presentation">
                <button class="nav-link" id="classes-tab" data-bs-toggle="tab" data-bs-target="#classes" type="button" role="tab">
                    <i class="fas fa-users"></i> Turmas
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="assignments-tab" data-bs-toggle="tab" data-bs-target="#assignments" type="button" role="tab">
                    <i class="fas fa-link"></i> Vinculações
                </button>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="adminTabsContent">
            <!-- Courses Tab -->
            <div class="tab-pane fade show active" id="courses" role="tabpanel">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-graduation-cap"></i> Gerenciar Cursos</h5>
                            </div>
                            <div class="card-body">
                                <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#courseModal">
                                    <i class="fas fa-plus"></i> Novo Curso
                                </button>
                                
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Nome</th>
                                                <th>Descrição</th>
                                                <th>Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($courses as $course): ?>
                                            <tr>
                                                <td><?php echo $course['id']; ?></td>
                                                <td><?php echo htmlspecialchars($course['name']); ?></td>
                                                <td><?php echo htmlspecialchars($course['description']); ?></td>
                                                <td>
                                                    <button class="btn btn-warning btn-sm" onclick="editCourse(<?php echo $course['id']; ?>, '<?php echo htmlspecialchars($course['name']); ?>', '<?php echo htmlspecialchars($course['description']); ?>')">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm" onclick="deleteCourse(<?php echo $course['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Professors Tab -->
            <div class="tab-pane fade" id="professors" role="tabpanel">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-chalkboard-teacher"></i> Gerenciar Professores</h5>
                            </div>
                            <div class="card-body">
                                <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#professorModal">
                                    <i class="fas fa-plus"></i> Novo Professor
                                </button>
                                
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Nome</th>
                                                <th>Email</th>
                                                <th>Telefone</th>
                                                <th>Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($professors as $professor): ?>
                                            <tr>
                                                <td><?php echo $professor['id']; ?></td>
                                                <td><?php echo htmlspecialchars($professor['name']); ?></td>
                                                <td><?php echo htmlspecialchars($professor['email']); ?></td>
                                                <td><?php echo htmlspecialchars($professor['phone']); ?></td>
                                                <td>
                                                    <button class="btn btn-warning btn-sm" onclick="editProfessor(<?php echo $professor['id']; ?>, '<?php echo htmlspecialchars($professor['name']); ?>', '<?php echo htmlspecialchars($professor['email']); ?>', '<?php echo htmlspecialchars($professor['phone']); ?>')">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm" onclick="deleteProfessor(<?php echo $professor['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Disciplines Tab -->
            <div class="tab-pane fade" id="disciplines" role="tabpanel">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-book"></i> Gerenciar Disciplinas</h5>
                            </div>
                            <div class="card-body">
                                <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#disciplineModal">
                                    <i class="fas fa-plus"></i> Nova Disciplina
                                </button>
                                
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Nome</th>
                                                <th>Curso</th>
                                                <th>Semestre</th>
                                                <th>Carga Horária</th>
                                                <th>Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($disciplines as $discipline): ?>
                                            <tr>
                                                <td><?php echo $discipline['id']; ?></td>
                                                <td><?php echo htmlspecialchars($discipline['name']); ?></td>
                                                <td><?php echo htmlspecialchars($discipline['course_name']); ?></td>
                                                <td><?php echo htmlspecialchars($discipline['semester']); ?></td>
                                                <td><?php echo htmlspecialchars($discipline['workload']); ?>h</td>
                                                <td>
                                                    <button class="btn btn-warning btn-sm" onclick="editDiscipline(<?php echo $discipline['id']; ?>, '<?php echo htmlspecialchars($discipline['name']); ?>', '<?php echo $discipline['course_id']; ?>', '<?php echo htmlspecialchars($discipline['semester']); ?>', '<?php echo htmlspecialchars($discipline['workload']); ?>')">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm" onclick="deleteDiscipline(<?php echo $discipline['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Schedules Tab -->
            <div class="tab-pane fade" id="schedules" role="tabpanel">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-clock"></i> Gerenciar Horários</h5>
                            </div>
                            <div class="card-body">
                                <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#scheduleModal">
                                    <i class="fas fa-plus"></i> Novo Horário
                                </button>
                                
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Início</th>
                                                <th>Fim</th>
                                                <th>Turno</th>
                                                <th>Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($schedules as $schedule): ?>
                                            <tr>
                                                <td><?php echo $schedule['id']; ?></td>
                                                <td><?php echo htmlspecialchars($schedule['start_time']); ?></td>
                                                <td><?php echo htmlspecialchars($schedule['end_time']); ?></td>
                                                <td><?php echo htmlspecialchars($schedule['shift']); ?></td>
                                                <td>
                                                    <button class="btn btn-warning btn-sm" onclick="editSchedule(<?php echo $schedule['id']; ?>, '<?php echo htmlspecialchars($schedule['start_time']); ?>', '<?php echo htmlspecialchars($schedule['end_time']); ?>', '<?php echo htmlspecialchars($schedule['shift']); ?>')">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm" onclick="deleteSchedule(<?php echo $schedule['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Assignments Tab -->
            <div class="tab-pane fade" id="assignments" role="tabpanel">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-link"></i> Gerenciar Vinculações Avançadas</h5>
                            </div>
                            <div class="card-body">
                                <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#courseAssignmentModal">
                                    <i class="fas fa-plus"></i> Nova Vinculação Curso-Disciplina-Horário-Professor
                                </button>

                                <!-- Filtros para Vinculações -->
                                <div class="row g-3 mb-3" id="assignmentFilters">
                                    <div class="col-md-3">
                                        <label class="form-label">Curso</label>
                                        <select class="form-control" id="filterAssignmentCourse">
                                            <option value="">Todos</option>
                                            <?php foreach ($courses as $course): ?>
                                            <option value="<?php echo htmlspecialchars($course['name']); ?>"><?php echo htmlspecialchars($course['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Professor</label>
                                        <select class="form-control" id="filterAssignmentProfessor">
                                            <option value="">Todos</option>
                                            <?php foreach ($professors as $professor): ?>
                                            <option value="<?php echo htmlspecialchars($professor['name']); ?>"><?php echo htmlspecialchars($professor['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Dia</label>
                                        <select class="form-control" id="filterAssignmentDay">
                                            <option value="">Todos</option>
                                            <option>Segunda-feira</option>
                                            <option>Terça-feira</option>
                                            <option>Quarta-feira</option>
                                            <option>Quinta-feira</option>
                                            <option>Sexta-feira</option>
                                            <option>Sábado</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Turno</label>
                                        <select class="form-control" id="filterAssignmentShift">
                                            <option value="">Todos</option>
                                            <option>Vespertino</option>
                                            <option>Noturno</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Busca</label>
                                        <input type="text" class="form-control" id="filterAssignmentSearch" placeholder="Disciplina, sala...">
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Curso</th>
                                                <th>Disciplina</th>
                                                <th>Professor</th>
                                                <th>Horário</th>
                                                <th>Dia</th>
                                                <th>Sala</th>
                                                <th>Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody id="courseAssignmentsBody">
                                            <?php foreach ($course_assignments as $assignment): ?>
                                            <tr data-course="<?php echo htmlspecialchars($assignment['course_name']); ?>" data-professor="<?php echo htmlspecialchars($assignment['professor_name']); ?>" data-day="<?php echo htmlspecialchars($assignment['day_of_week']); ?>" data-shift="<?php echo htmlspecialchars($assignment['shift']); ?>" data-discipline="<?php echo htmlspecialchars($assignment['discipline_name']); ?>" data-room="<?php echo htmlspecialchars($assignment['room_id']); ?>">
                                                <td><?php echo $assignment['id']; ?></td>
                                                <td><?php echo htmlspecialchars($assignment['course_name']); ?></td>
                                                <td><?php echo htmlspecialchars($assignment['discipline_name']); ?></td>
                                                <td><?php echo htmlspecialchars($assignment['professor_name']); ?></td>
                                                <td>
                                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($assignment['shift']); ?></span>
                                                    <span class="ms-1"><?php echo htmlspecialchars($assignment['start_time'] . ' - ' . $assignment['end_time']); ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info text-dark"><?php echo htmlspecialchars($assignment['day_of_week']); ?></span>
                                                </td>
                                                <td>
                                                    <?php if (!empty($assignment['room_id'])): ?>
                                                        <span class="badge bg-success"><?php echo htmlspecialchars($assignment['room_id']); ?></span>
                                                    <?php else: ?>
                                                        <span class="badge bg-light text-dark">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <button class="btn btn-danger btn-sm" onclick="deleteCourseAssignment(<?php echo $assignment['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Seção de Vinculações Simples (Professor-Disciplina) -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-user-graduate"></i> Vinculações Simples (Professor-Disciplina)</h5>
                            </div>
                            <div class="card-body">
                                <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#assignmentModal">
                                    <i class="fas fa-plus"></i> Nova Vinculação Professor-Disciplina
                                </button>
                                
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Professor</th>
                                                <th>Disciplina</th>
                                                <th>Curso</th>
                                                <th>Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($professor_disciplines as $assignment): ?>
                                            <tr>
                                                <td><?php echo $assignment['id']; ?></td>
                                                <td><?php echo htmlspecialchars($assignment['professor_name']); ?></td>
                                                <td><?php echo htmlspecialchars($assignment['discipline_name']); ?></td>
                                                <td><?php echo htmlspecialchars($assignment['course_name']); ?></td>
                                                <td>
                                                    <button class="btn btn-danger btn-sm" onclick="deleteAssignment(<?php echo $assignment['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Classes Tab -->
            <div class="tab-pane fade" id="classes" role="tabpanel">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-users"></i> Gerenciar Turmas</h5>
                            </div>
                            <div class="card-body">
                                <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#classModal">
                                    <i class="fas fa-plus"></i> Nova Turma
                                </button>
                                
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Nome da Turma</th>
                                                <th>Curso</th>
                                                <th>Semestre</th>
                                                <th>Turno</th>
                                                <th>Máx. Alunos</th>
                                                <th>Descrição</th>
                                                <th>Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($classes as $class): ?>
                                            <tr>
                                                <td><?php echo $class['id']; ?></td>
                                                <td><?php echo htmlspecialchars($class['name']); ?></td>
                                                <td><?php echo htmlspecialchars($class['course_name']); ?></td>
                                                <td><?php echo htmlspecialchars($class['semester']); ?></td>
                                                <td><?php echo htmlspecialchars($class['shift']); ?></td>
                                                <td><?php echo htmlspecialchars($class['max_students']); ?></td>
                                                <td><?php echo htmlspecialchars($class['description']); ?></td>
                                                <td>
                                                    <button class="btn btn-warning btn-sm" onclick="editClass(<?php echo $class['id']; ?>, '<?php echo htmlspecialchars($class['name']); ?>', '<?php echo $class['course_id']; ?>', '<?php echo htmlspecialchars($class['semester']); ?>', '<?php echo htmlspecialchars($class['shift']); ?>', '<?php echo htmlspecialchars($class['max_students']); ?>', '<?php echo htmlspecialchars($class['description']); ?>')">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm" onclick="deleteClass(<?php echo $class['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Seção de Grade Curricular -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-print"></i> Imprimir Grade Curricular</h5>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="courseFilter" class="form-label">Selecionar Curso</label>
                                        <select class="form-control" id="courseFilter">
                                            <option value="">Selecione um curso</option>
                                            <?php foreach ($courses as $course): ?>
                                            <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="semesterFilter" class="form-label">Selecionar Semestre</label>
                                        <select class="form-control" id="semesterFilter">
                                            <option value="">Todos os semestres</option>
                                            <option value="1º Semestre">1º Semestre</option>
                                            <option value="2º Semestre">2º Semestre</option>
                                            <option value="3º Semestre">3º Semestre</option>
                                            <option value="4º Semestre">4º Semestre</option>
                                            <option value="5º Semestre">5º Semestre</option>
                                            <option value="6º Semestre">6º Semestre</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <button class="btn btn-primary" id="printGradeBtn" disabled>
                                        <i class="fas fa-print"></i> Imprimir Grade do Curso
                                    </button>
                                </div>

                                <div id="gradePreview" class="d-none">
                                    <div class="card">
                                        <div class="card-header">
                                            <h6 class="mb-0">Pré-visualização da Grade</h6>
                                        </div>
                                        <div class="card-body" id="gradeContent">
                                            <!-- Conteúdo da grade será inserido aqui -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Course Modal -->
    <div class="modal fade" id="courseModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Novo Curso</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="courseForm">
                    <div class="modal-body">
                        <input type="hidden" id="courseId" name="id">
                        <div class="mb-3">
                            <label for="courseName" class="form-label">Nome do Curso</label>
                            <input type="text" class="form-control" id="courseName" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="courseDescription" class="form-label">Descrição</label>
                            <textarea class="form-control" id="courseDescription" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Professor Modal -->
    <div class="modal fade" id="professorModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Novo Professor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="professorForm">
                    <div class="modal-body">
                        <input type="hidden" id="professorId" name="id">
                        <div class="mb-3">
                            <label for="professorName" class="form-label">Nome do Professor</label>
                            <input type="text" class="form-control" id="professorName" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="professorEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="professorEmail" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="professorPhone" class="form-label">Telefone</label>
                            <input type="tel" class="form-control" id="professorPhone" name="phone">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Discipline Modal -->
    <div class="modal fade" id="disciplineModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nova Disciplina</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="disciplineForm">
                    <div class="modal-body">
                        <input type="hidden" id="disciplineId" name="id">
                        <div class="mb-3">
                            <label for="disciplineName" class="form-label">Nome da Disciplina</label>
                            <input type="text" class="form-control" id="disciplineName" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="disciplineCourse" class="form-label">Curso</label>
                            <select class="form-control" id="disciplineCourse" name="course_id" required>
                                <option value="">Selecione um curso</option>
                                <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="disciplineSemester" class="form-label">Semestre</label>
                            <select class="form-control" id="disciplineSemester" name="semester" required>
                                <option value="">Selecione o semestre</option>
                                <option value="1º Semestre">1º Semestre</option>
                                <option value="2º Semestre">2º Semestre</option>
                                <option value="3º Semestre">3º Semestre</option>
                                <option value="4º Semestre">4º Semestre</option>
                                <option value="5º Semestre">5º Semestre</option>
                                <option value="6º Semestre">6º Semestre</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="disciplineWorkload" class="form-label">Carga Horária (horas)</label>
                            <input type="number" class="form-control" id="disciplineWorkload" name="workload" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Schedule Modal -->
    <div class="modal fade" id="scheduleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Novo Horário</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="scheduleForm">
                    <div class="modal-body">
                        <input type="hidden" id="scheduleId" name="id">
                        <div class="mb-3">
                            <label for="scheduleStart" class="form-label">Horário de Início</label>
                            <input type="time" class="form-control" id="scheduleStart" name="start_time" required>
                        </div>
                        <div class="mb-3">
                            <label for="scheduleEnd" class="form-label">Horário de Fim</label>
                            <input type="time" class="form-control" id="scheduleEnd" name="end_time" required>
                        </div>
                        <div class="mb-3">
                            <label for="scheduleShift" class="form-label">Turno</label>
                            <select class="form-control" id="scheduleShift" name="shift" required>
                                <option value="">Selecione o turno</option>
                                <option value="Vespertino">Vespertino</option>
                                <option value="Noturno">Noturno</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Assignment Modal -->
    <div class="modal fade" id="assignmentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nova Vinculação</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="assignmentForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="assignmentProfessor" class="form-label">Professor</label>
                            <select class="form-control" id="assignmentProfessor" name="professor_id" required>
                                <option value="">Selecione um professor</option>
                                <?php foreach ($professors as $professor): ?>
                                <option value="<?php echo $professor['id']; ?>"><?php echo htmlspecialchars($professor['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="assignmentDiscipline" class="form-label">Disciplina</label>
                            <select class="form-control" id="assignmentDiscipline" name="discipline_id" required>
                                <option value="">Selecione uma disciplina</option>
                                <?php foreach ($disciplines as $discipline): ?>
                                <option value="<?php echo $discipline['id']; ?>"><?php echo htmlspecialchars($discipline['name']); ?> - <?php echo htmlspecialchars($discipline['course_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Class Modal -->
    <div class="modal fade" id="classModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nova Turma</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="classForm">
                    <div class="modal-body">
                        <input type="hidden" id="classId" name="id">
                        <div class="mb-3">
                            <label for="className" class="form-label">Nome da Turma</label>
                            <input type="text" class="form-control" id="className" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="classCourse" class="form-label">Curso</label>
                            <select class="form-control" id="classCourse" name="course_id" required>
                                <option value="">Selecione um curso</option>
                                <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="classSemester" class="form-label">Semestre</label>
                            <select class="form-control" id="classSemester" name="semester" required>
                                <option value="">Selecione o semestre</option>
                                <option value="1º Semestre">1º Semestre</option>
                                <option value="2º Semestre">2º Semestre</option>
                                <option value="3º Semestre">3º Semestre</option>
                                <option value="4º Semestre">4º Semestre</option>
                                <option value="5º Semestre">5º Semestre</option>
                                <option value="6º Semestre">6º Semestre</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="classShift" class="form-label">Turno</label>
                            <select class="form-control" id="classShift" name="shift" required>
                                <option value="">Selecione o turno</option>
                                <option value="Vespertino">Vespertino</option>
                                <option value="Noturno">Noturno</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="classMaxStudents" class="form-label">Máximo de Alunos</label>
                            <input type="number" class="form-control" id="classMaxStudents" name="max_students" required min="1">
                        </div>
                        <div class="mb-3">
                            <label for="classDescription" class="form-label">Descrição</label>
                            <textarea class="form-control" id="classDescription" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Course Assignment Modal -->
    <div class="modal fade" id="courseAssignmentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nova Vinculação Curso-Disciplina-Horário-Professor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="courseAssignmentForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="courseAssignmentCourse" class="form-label">Curso</label>
                                    <select class="form-control" id="courseAssignmentCourse" name="course_id" required>
                                        <option value="">Selecione um curso</option>
                                        <?php foreach ($courses as $course): ?>
                                        <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="courseAssignmentRoom" class="form-label">Sala</label>
                                    <input type="text" class="form-control" id="courseAssignmentRoom" name="room_id" placeholder="Ex: Sala 10, GTI4">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Disciplinas</label>
                            <div class="row" id="disciplineCheckboxes">
                                <?php foreach ($disciplines as $discipline): ?>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="discipline_ids[]" value="<?php echo $discipline['id']; ?>" id="discipline_<?php echo $discipline['id']; ?>">
                                        <label class="form-check-label" for="discipline_<?php echo $discipline['id']; ?>">
                                            <?php echo htmlspecialchars($discipline['name']); ?> - <?php echo htmlspecialchars($discipline['course_name']); ?>
                                        </label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Professores</label>
                            <div class="row" id="professorCheckboxes">
                                <?php foreach ($professors as $professor): ?>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="professor_ids[]" value="<?php echo $professor['id']; ?>" id="professor_<?php echo $professor['id']; ?>">
                                        <label class="form-check-label" for="professor_<?php echo $professor['id']; ?>">
                                            <?php echo htmlspecialchars($professor['name']); ?>
                                        </label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Horários</label>
                            <div class="row" id="scheduleCheckboxes">
                                <?php foreach ($schedules as $schedule): ?>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="schedule_ids[]" value="<?php echo $schedule['id']; ?>" id="schedule_<?php echo $schedule['id']; ?>">
                                        <label class="form-check-label" for="schedule_<?php echo $schedule['id']; ?>">
                                            <?php echo htmlspecialchars($schedule['start_time'] . ' - ' . $schedule['end_time']); ?> (<?php echo htmlspecialchars($schedule['shift']); ?>)
                                        </label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Dias da Semana</label>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="days_of_week[]" value="Segunda-feira" id="day_monday">
                                        <label class="form-check-label" for="day_monday">Segunda-feira</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="days_of_week[]" value="Terça-feira" id="day_tuesday">
                                        <label class="form-check-label" for="day_tuesday">Terça-feira</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="days_of_week[]" value="Quarta-feira" id="day_wednesday">
                                        <label class="form-check-label" for="day_wednesday">Quarta-feira</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="days_of_week[]" value="Quinta-feira" id="day_thursday">
                                        <label class="form-check-label" for="day_thursday">Quinta-feira</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="days_of_week[]" value="Sexta-feira" id="day_friday">
                                        <label class="form-check-label" for="day_friday">Sexta-feira</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="days_of_week[]" value="Sábado" id="day_saturday">
                                        <label class="form-check-label" for="day_saturday">Sábado</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <strong>Nota:</strong> Esta funcionalidade criará vinculações para todas as combinações selecionadas. 
                            Por exemplo: se você selecionar 2 disciplinas, 2 professores, 2 horários e 3 dias, 
                            serão criadas 2 × 2 × 2 × 3 = 24 vinculações.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Criar Vinculações</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Course form handling
        document.getElementById('courseForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const action = document.getElementById('courseId').value ? 'update_course' : 'create_course';
            formData.append('action', action);
            
            fetch('admin.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if (data.success) {
                    location.reload();
                }
            });
        });

        // Professor form handling
        document.getElementById('professorForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const action = document.getElementById('professorId').value ? 'update_professor' : 'create_professor';
            formData.append('action', action);
            
            fetch('admin.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if (data.success) {
                    location.reload();
                }
            });
        });

        // Discipline form handling
        document.getElementById('disciplineForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const action = document.getElementById('disciplineId').value ? 'update_discipline' : 'create_discipline';
            formData.append('action', action);
            
            fetch('admin.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if (data.success) {
                    location.reload();
                }
            });
        });

        // Schedule form handling
        document.getElementById('scheduleForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const action = document.getElementById('scheduleId').value ? 'update_schedule' : 'create_schedule';
            formData.append('action', action);
            
            fetch('admin.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if (data.success) {
                    location.reload();
                }
            });
        });

        // Assignment form handling
        document.getElementById('assignmentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'assign_professor_discipline');
            
            fetch('admin.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if (data.success) {
                    location.reload();
                }
            });
        });

        // Class form handling
        document.getElementById('classForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const action = document.getElementById('classId').value ? 'update_class' : 'create_class';
            formData.append('action', action);
            
            fetch('admin.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if (data.success) {
                    location.reload();
                }
            });
        });

        // Course Assignment form handling
        document.getElementById('courseAssignmentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'create_course_assignment');
            
            // Validate that at least one option is selected in each category
            const disciplines = formData.getAll('discipline_ids[]');
            const professors = formData.getAll('professor_ids[]');
            const schedules = formData.getAll('schedule_ids[]');
            const days = formData.getAll('days_of_week[]');
            
            if (disciplines.length === 0) {
                alert('Selecione pelo menos uma disciplina.');
                return;
            }
            if (professors.length === 0) {
                alert('Selecione pelo menos um professor.');
                return;
            }
            if (schedules.length === 0) {
                alert('Selecione pelo menos um horário.');
                return;
            }
            if (days.length === 0) {
                alert('Selecione pelo menos um dia da semana.');
                return;
            }
            
            // Show confirmation with total number of assignments
            const totalAssignments = disciplines.length * professors.length * schedules.length * days.length;
            if (!confirm(`Isso criará ${totalAssignments} vinculações. Deseja continuar?`)) {
                return;
            }
            
            fetch('admin.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if (data.success) {
                    location.reload();
                }
            });
        });

        // Edit functions
        function editCourse(id, name, description) {
            document.getElementById('courseId').value = id;
            document.getElementById('courseName').value = name;
            document.getElementById('courseDescription').value = description;
            document.querySelector('#courseModal .modal-title').textContent = 'Editar Curso';
            new bootstrap.Modal(document.getElementById('courseModal')).show();
        }

        function editProfessor(id, name, email, phone) {
            document.getElementById('professorId').value = id;
            document.getElementById('professorName').value = name;
            document.getElementById('professorEmail').value = email;
            document.getElementById('professorPhone').value = phone;
            document.querySelector('#professorModal .modal-title').textContent = 'Editar Professor';
            new bootstrap.Modal(document.getElementById('professorModal')).show();
        }

        function editDiscipline(id, name, courseId, semester, workload) {
            document.getElementById('disciplineId').value = id;
            document.getElementById('disciplineName').value = name;
            document.getElementById('disciplineCourse').value = courseId;
            document.getElementById('disciplineSemester').value = semester;
            document.getElementById('disciplineWorkload').value = workload;
            document.querySelector('#disciplineModal .modal-title').textContent = 'Editar Disciplina';
            new bootstrap.Modal(document.getElementById('disciplineModal')).show();
        }

        function editSchedule(id, startTime, endTime, shift) {
            document.getElementById('scheduleId').value = id;
            document.getElementById('scheduleStart').value = startTime;
            document.getElementById('scheduleEnd').value = endTime;
            document.getElementById('scheduleShift').value = shift;
            document.querySelector('#scheduleModal .modal-title').textContent = 'Editar Horário';
            new bootstrap.Modal(document.getElementById('scheduleModal')).show();
        }

        function editClass(id, name, courseId, semester, shift, maxStudents, description) {
            document.getElementById('classId').value = id;
            document.getElementById('className').value = name;
            document.getElementById('classCourse').value = courseId;
            document.getElementById('classSemester').value = semester;
            document.getElementById('classShift').value = shift;
            document.getElementById('classMaxStudents').value = maxStudents;
            document.getElementById('classDescription').value = description;
            document.querySelector('#classModal .modal-title').textContent = 'Editar Turma';
            new bootstrap.Modal(document.getElementById('classModal')).show();
        }

        // Delete functions
        function deleteCourse(id) {
            if (confirm('Tem certeza que deseja excluir este curso?')) {
                const formData = new FormData();
                formData.append('action', 'delete_course');
                formData.append('id', id);
                
                fetch('admin.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        location.reload();
                    }
                });
            }
        }

        function deleteProfessor(id) {
            if (confirm('Tem certeza que deseja excluir este professor?')) {
                const formData = new FormData();
                formData.append('action', 'delete_professor');
                formData.append('id', id);
                
                fetch('admin.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        location.reload();
                    }
                });
            }
        }

        function deleteDiscipline(id) {
            if (confirm('Tem certeza que deseja excluir esta disciplina?')) {
                const formData = new FormData();
                formData.append('action', 'delete_discipline');
                formData.append('id', id);
                
                fetch('admin.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        location.reload();
                    }
                });
            }
        }

        function deleteSchedule(id) {
            if (confirm('Tem certeza que deseja excluir este horário?')) {
                const formData = new FormData();
                formData.append('action', 'delete_schedule');
                formData.append('id', id);
                
                fetch('admin.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        location.reload();
                    }
                });
            }
        }

        function deleteAssignment(id) {
            if (confirm('Tem certeza que deseja excluir esta vinculação?')) {
                const formData = new FormData();
                formData.append('action', 'delete_assignment');
                formData.append('id', id);
                
                fetch('admin.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        location.reload();
                    }
                });
            }
        }

        function deleteClass(id) {
            if (confirm('Tem certeza que deseja excluir esta turma?')) {
                const formData = new FormData();
                formData.append('action', 'delete_class');
                formData.append('id', id);
                
                fetch('admin.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        location.reload();
                    }
                });
            }
        }

        function deleteCourseAssignment(id) {
            if (confirm('Tem certeza que deseja excluir esta vinculação?')) {
                const formData = new FormData();
                formData.append('action', 'delete_course_assignment');
                formData.append('id', id);
                
                fetch('admin.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        location.reload();
                    }
                });
            }
        }

        // Reset forms when modals are closed
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('hidden.bs.modal', function() {
                this.querySelector('form').reset();
                this.querySelector('input[type="hidden"]').value = '';
                const title = this.querySelector('.modal-title');
                if (title.textContent.includes('Editar')) {
                    title.textContent = title.textContent.replace('Editar', 'Novo');
                }
            });
        });

        // Funcionalidade da aba de Turmas
        let courseData = <?php echo json_encode($courses); ?>;
        let disciplineData = <?php echo json_encode($disciplines); ?>;
        let professorDisciplineData = <?php echo json_encode($professor_disciplines); ?>;
        let courseAssignmentsData = <?php echo json_encode($course_assignments); ?>;

        // Event listeners para os filtros
        document.getElementById('courseFilter').addEventListener('change', function() {
            updatePrintButton();
            if (this.value) {
                loadGradePreview();
            } else {
                hideGradePreview();
            }
        });

        document.getElementById('semesterFilter').addEventListener('change', function() {
            if (document.getElementById('courseFilter').value) {
                loadGradePreview();
            }
        });

        document.getElementById('printGradeBtn').addEventListener('click', function() {
            printGrade();
        });

        function updatePrintButton() {
            const courseFilter = document.getElementById('courseFilter');
            const printBtn = document.getElementById('printGradeBtn');
            
            if (courseFilter.value) {
                printBtn.disabled = false;
            } else {
                printBtn.disabled = true;
                hideGradePreview();
            }
        }

        function loadGradePreview() {
            const courseId = document.getElementById('courseFilter').value;
            const semesterFilter = document.getElementById('semesterFilter').value;
            
            if (!courseId) return;

            const course = courseData.find(c => c.id == courseId);
            if (!course) return;

            // Filtrar disciplinas por curso
            let filteredDisciplines = disciplineData.filter(d => d.course_id == courseId);
            
            // Filtrar por semestre se selecionado
            if (semesterFilter) {
                filteredDisciplines = filteredDisciplines.filter(d => d.semester === semesterFilter);
            }

            // Agrupar disciplinas por semestre
            const disciplinesBySemester = {};
            filteredDisciplines.forEach(discipline => {
                if (!disciplinesBySemester[discipline.semester]) {
                    disciplinesBySemester[discipline.semester] = [];
                }
                disciplinesBySemester[discipline.semester].push(discipline);
            });

            // Gerar HTML da grade
            const gradeHTML = generateGradeHTML(course.name, disciplinesBySemester);
            
            document.getElementById('gradeContent').innerHTML = gradeHTML;
            document.getElementById('gradePreview').classList.remove('d-none');
        }

        function generateGradeHTML(courseName, disciplinesBySemester) {
            const semesters = Object.keys(disciplinesBySemester).sort();
            let html = `
                <div class="printable-grade">
                    <h3 class="text-center mb-4">Grade Curricular - ${courseName}</h3>
                    <table class="grade-table">
                        <thead>
                            <tr>
                                <th>Disciplina</th>
                                <th>Semestre</th>
                                <th>Carga Horária</th>
                                <th>Professor</th>
                                <th>Horário</th>
                                <th>Dia</th>
                                <th>Sala</th>
                            </tr>
                        </thead>
                        <tbody>
            `;

            // Para cada semestre, listar todas as disciplinas
            semesters.forEach(semester => {
                const disciplines = disciplinesBySemester[semester] || [];
                disciplines.forEach(discipline => {
                    html += '<tr>';
                    html += `<td><strong>${discipline.name}</strong></td>`;
                    html += `<td>${semester}</td>`;
                    html += `<td>${discipline.workload}h</td>`;
                    
                    // Buscar professor vinculado
                    const assignment = professorDisciplineData.find(pd => pd.discipline_id == discipline.id);
                    const professorName = assignment ? assignment.professor_name : 'Não atribuído';
                    html += `<td>${professorName}</td>`;
                    
                    // Buscar horários para esta disciplina
                    const courseAssignment = courseAssignmentsData.find(ca => ca.discipline_id == discipline.id);
                    if (courseAssignment) {
                        html += `<td>${courseAssignment.start_time} - ${courseAssignment.end_time}</td>`;
                        html += `<td>${courseAssignment.day_of_week || '-'}</td>`;
                        html += `<td>${courseAssignment.room_id || '-'}</td>`;
                    } else {
                        html += '<td>-</td>';
                        html += '<td>-</td>';
                        html += '<td>-</td>';
                    }
                    
                    html += '</tr>';
                });
            });

            html += `
                        </tbody>
                    </table>
                </div>
            `;

            return html;
        }

        function hideGradePreview() {
            document.getElementById('gradePreview').classList.add('d-none');
        }

        function printGrade() {
            const gradeContent = document.getElementById('gradeContent').innerHTML;
            
            // Criar uma nova janela para impressão
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Grade Curricular</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .grade-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                        .grade-table th, .grade-table td { border: 1px solid #000; padding: 6px; text-align: left; vertical-align: top; }
                        .grade-table th { text-align: center; background-color: #f0f0f0; font-weight: bold; }
                        .grade-table td:first-child { font-weight: bold; background-color: #f8f9fa; }
                        .grade-table td:nth-child(2) { text-align: center; background-color: #e3f2fd; font-weight: bold; }
                        .grade-table td:nth-child(3), .grade-table td:nth-child(4), .grade-table td:nth-child(5), .grade-table td:nth-child(6), .grade-table td:nth-child(7) { text-align: center; }
                        h3 { text-align: center; margin-bottom: 30px; }
                    </style>
                </head>
                <body>
                    ${gradeContent}
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        }

        // Filtro da tabela de Vinculações (Assignments)
        const courseAssignmentsBody = document.getElementById('courseAssignmentsBody');
        const filterAssignmentCourse = document.getElementById('filterAssignmentCourse');
        const filterAssignmentProfessor = document.getElementById('filterAssignmentProfessor');
        const filterAssignmentDay = document.getElementById('filterAssignmentDay');
        const filterAssignmentShift = document.getElementById('filterAssignmentShift');
        const filterAssignmentSearch = document.getElementById('filterAssignmentSearch');

        function applyAssignmentFilters() {
            const course = (filterAssignmentCourse?.value || '').toLowerCase();
            const professor = (filterAssignmentProfessor?.value || '').toLowerCase();
            const day = (filterAssignmentDay?.value || '').toLowerCase();
            const shift = (filterAssignmentShift?.value || '').toLowerCase();
            const search = (filterAssignmentSearch?.value || '').toLowerCase();

            if (!courseAssignmentsBody) return;

            Array.from(courseAssignmentsBody.querySelectorAll('tr')).forEach(row => {
                const rCourse = (row.dataset.course || '').toLowerCase();
                const rProfessor = (row.dataset.professor || '').toLowerCase();
                const rDay = (row.dataset.day || '').toLowerCase();
                const rShift = (row.dataset.shift || '').toLowerCase();
                const rDiscipline = (row.dataset.discipline || '').toLowerCase();
                const rRoom = (row.dataset.room || '').toLowerCase();

                const matchesCourse = !course || rCourse === course;
                const matchesProfessor = !professor || rProfessor === professor;
                const matchesDay = !day || rDay === day;
                const matchesShift = !shift || rShift === shift;
                const matchesSearch = !search || rDiscipline.includes(search) || rRoom.includes(search);

                row.style.display = (matchesCourse && matchesProfessor && matchesDay && matchesShift && matchesSearch) ? '' : 'none';
            });
        }

        [filterAssignmentCourse, filterAssignmentProfessor, filterAssignmentDay, filterAssignmentShift].forEach(el => {
            if (el) el.addEventListener('change', applyAssignmentFilters);
        });
        if (filterAssignmentSearch) filterAssignmentSearch.addEventListener('input', applyAssignmentFilters);
    </script>
</body>
</html>
