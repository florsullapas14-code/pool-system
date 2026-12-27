<?php
declare(strict_types=1);

/** MARIDEN RESORT MANAGEMENT SYSTEM JSON API. Uses the existing php/db_connect.php. */
session_start();
require_once __DIR__ . '/../php/db_connect.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $code, array $data): never {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function body(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') return [];
    $data = json_decode($raw, true);
    if (!is_array($data)) respond(400, ['error' => 'Request body must be a JSON object.']);
    return $data;
}
function need_method(array $allowed): void {
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        respond(405, ['error' => 'Method not allowed.']);
    }
}
function user_id(): int {
    return (int)($_SESSION['user_id'] ?? 0);
}
function role(): string {
    return strtolower((string)($_SESSION['role'] ?? ''));
}
function auth(bool $admin = false): int {
    $id = user_id();
    if (!$id) respond(401, ['error' => 'Authentication required. Sign in through the existing application first.']);
    if ($admin && !in_array(role(), ['admin', 'administrator'], true)) respond(403, ['error' => 'Administrator access required.']);
    return $id;
}
function object_id(): ?int {
    $id = $_GET['id'] ?? null;
    if ($id === null) return null;
    if (!ctype_digit((string)$id) || (int)$id < 1) respond(400, ['error' => 'id must be a positive integer.']);
    return (int)$id;
}
function date_valid(mixed $value): bool {
    if (!is_string($value)) return false;
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    return $d && $d->format('Y-m-d') === $value;
}
function rows(mysqli $db, string $sql, string $types = '', array $values = []): array {
    $st = $db->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$values);
    $st->execute();
    $result = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
    return $result;
}
function one(mysqli $db, string $sql, string $types = '', array $values = []): ?array {
    return rows($db, $sql, $types, $values)[0] ?? null;
}
function has_column(mysqli $db, string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (!array_key_exists($key, $cache)) {
        $cache[$key] = (bool)one($db, 'SELECT 1 AS found FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', 'ss', [$table, $column]);
    }
    return $cache[$key];
}
function booking_conflict(mysqli $db, int $roomId, string $roomName, string $from, string $to): bool {
    $roomClause = 'room_id = ?';
    $types = 'iss';
    $values = [$roomId, $from, $to];
    if (has_column($db, 'bookings', 'room_type')) {
        // Legacy web bookings store a room label instead of room_id.
        $roomClause = '(room_id = ? OR (room_id IS NULL AND room_type LIKE CONCAT("%", ?, "%")))';
        $types = 'isss';
        $values = [$roomId, $roomName, $from, $to];
    }
    return (bool)one($db, "SELECT id FROM bookings WHERE $roomClause AND LOWER(status) IN ('pending','confirmed','checked-in','checked in') AND NOT (check_out <= ? OR check_in >= ?) LIMIT 1", $types, $values);
}
function positive_int(mixed $v, string $name): int {
    if (filter_var($v, FILTER_VALIDATE_INT) === false || (int)$v < 1) respond(422, ['error' => "$name must be a positive integer."]);
    return (int)$v;
}
function required_string(array $data, string $key, int $max): string {
    $v = $data[$key] ?? null;
    if (!is_string($v) || trim($v) === '' || mb_strlen(trim($v)) > $max) respond(422, ['error' => "$key is required and must be at most $max characters."]);
    return trim($v);
}

try {
    $parts = array_values(array_filter(explode('/', trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/')), 'strlen'));
    // Support installations served from a project subdirectory.
    $apiAt = array_search('api', $parts, true);
    $resource = $apiAt === false ? '' : ($parts[$apiAt + 1] ?? '');
    $id = object_id();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $input = in_array($method, ['POST', 'PUT', 'PATCH'], true) ? body() : [];

    if ($resource === '') {
        need_method(['GET']);
        respond(200, ['name' => 'Mariden Resort Management API', 'version' => '1.0', 'documentation' => 'API_DOCUMENTATION.md']);
    }

    // 1. Rooms and 7. Resort services (the supplied schema has no services table).
    if ($resource === 'rooms' || $resource === 'services') {
        $isService = $resource === 'services';
        $filter = $isService ? "category = 'Service'" : "(category IS NULL OR category <> 'Service')";
        if ($method === 'GET') {
            $sql = "SELECT id, room_name, category, rate, description, status FROM rooms WHERE $filter";
            $values = []; $types = '';
            if ($id !== null) { $sql .= ' AND id = ?'; $types = 'i'; $values[] = $id; }
            if (!empty($_GET['category'])) { $sql .= ' AND category = ?'; $types .= 's'; $values[] = (string)$_GET['category']; }
            $result = rows($conn, $sql . ' ORDER BY id', $types, $values);
            if ($id !== null && !$result) respond(404, ['error' => 'Record not found.']);
            respond(200, ['data' => $result]);
        }
        auth(true);
        if ($method === 'POST') {
            need_method(['POST']);
            $name = required_string($input, 'room_name', 150);
            $category = $isService ? 'Service' : (isset($input['category']) ? required_string($input, 'category', 100) : null);
            $rate = $input['rate'] ?? null;
            if (!is_numeric($rate) || (float)$rate < 0) respond(422, ['error' => 'rate must be a non-negative number.']);
            $description = isset($input['description']) ? (string)$input['description'] : null;
            $status = $input['status'] ?? 'Available';
            if (!in_array($status, ['Available', 'Reserved', 'Maintenance'], true)) respond(422, ['error' => 'Invalid status.']);
            $st = $conn->prepare('INSERT INTO rooms (room_name, category, rate, description, status) VALUES (?, ?, ?, ?, ?)');
            $st->bind_param('ssdss', $name, $category, $rate, $description, $status); $st->execute();
            respond(201, ['data' => one($conn, 'SELECT id, room_name, category, rate, description, status FROM rooms WHERE id = ?', 'i', [$conn->insert_id])]);
        }
        if ($method === 'PUT') {
            need_method(['PUT']); if (!$id) respond(400, ['error' => 'id is required.']);
            $old = one($conn, "SELECT * FROM rooms WHERE id = ? AND $filter", 'i', [$id]);
            if (!$old) respond(404, ['error' => 'Room/service not found.']);
            $name = isset($input['room_name']) ? required_string($input, 'room_name', 150) : $old['room_name'];
            $category = $isService ? 'Service' : ($input['category'] ?? $old['category']);
            $rate = $input['rate'] ?? $old['rate'];
            if (!is_numeric($rate) || (float)$rate < 0) respond(422, ['error' => 'rate must be non-negative.']);
            $desc = $input['description'] ?? $old['description']; $status = $input['status'] ?? $old['status'];
            if (!in_array($status, ['Available', 'Reserved', 'Maintenance'], true)) respond(422, ['error' => 'Invalid status.']);
            $st=$conn->prepare('UPDATE rooms SET room_name=?, category=?, rate=?, description=?, status=? WHERE id=?'); $st->bind_param('ssdssi',$name,$category,$rate,$desc,$status,$id); $st->execute();
            respond(200, ['data'=>one($conn,'SELECT id, room_name, category, rate, description, status FROM rooms WHERE id=?','i',[$id])]);
        }
        if ($method === 'DELETE') {
            need_method(['DELETE']); if (!$id) respond(400,['error'=>'id is required.']);
            $st=$conn->prepare("DELETE FROM rooms WHERE id=? AND $filter"); $st->bind_param('i',$id); $st->execute();
            if (!$st->affected_rows) respond(404,['error'=>'Room/service not found or has bookings.']);
            respond(200,['message'=>'Deleted.']);
        }
        need_method(['GET','POST','PUT','DELETE']);
    }

    // 2. Availability: half-open date interval; pending and confirmed reservations block dates.
    if ($resource === 'availability') {
        need_method(['GET']);
        $roomId=positive_int($_GET['room_id']??null,'room_id'); $from=$_GET['check_in']??''; $to=$_GET['check_out']??'';
        if (!date_valid($from) || !date_valid($to) || $to <= $from) respond(422,['error'=>'Provide valid check_in and check_out dates (check_out must be later).']);
        $room=one($conn,'SELECT id,status FROM rooms WHERE id=?','i',[$roomId]); if (!$room) respond(404,['error'=>'Room not found.']);
        $roomData=one($conn,'SELECT room_name FROM rooms WHERE id=?','i',[$roomId]);
        $available=$room['status']==='Available' && !booking_conflict($conn,$roomId,(string)$roomData['room_name'],$from,$to);
        respond(200,['room_id'=>$roomId,'check_in'=>$from,'check_out'=>$to,'available'=>$available]);
    }

    // 3. Reservations/bookings and 5. check-in/check-out status changes.
    if ($resource === 'bookings') {
        if ($method==='GET') {
            $uid=auth(); $admin=in_array(role(),['admin','administrator','staff'],true);
            $sql='SELECT b.id,b.user_id,b.room_id,b.check_in,b.check_out,b.guests,b.total_amount,b.status,b.created_at,r.room_name FROM bookings b LEFT JOIN rooms r ON r.id=b.room_id';
            $result=$admin ? rows($conn,$sql.' ORDER BY b.id DESC') : rows($conn,$sql.' WHERE b.user_id=? ORDER BY b.id DESC','i',[$uid]);
            if ($id!==null) { $result=array_values(array_filter($result,fn($r)=>(int)$r['id']===$id)); if (!$result) respond(404,['error'=>'Booking not found.']); }
            respond(200,['data'=>$result]);
        }
        if ($method==='POST') {
            $uid=auth(); $roomId=positive_int($input['room_id']??null,'room_id');
            $from=$input['check_in']??''; $to=$input['check_out']??''; $guests=positive_int($input['guests']??1,'guests');
            if (!date_valid($from)||!date_valid($to)||$to<=$from) respond(422,['error'=>'Valid check_in and later check_out are required.']);
            $conn->begin_transaction();
            try {
                $room=one($conn,'SELECT id,room_name,rate,status FROM rooms WHERE id=? FOR UPDATE','i',[$roomId]);
                if (!$room || $room['status']!=='Available') { $conn->rollback(); respond(409,['error'=>'Room is unavailable.']); }
                if (booking_conflict($conn,$roomId,(string)$room['room_name'],$from,$to)) { $conn->rollback(); respond(409,['error'=>'Room already has an overlapping reservation.']); }
                $nights=(new DateTime($from))->diff(new DateTime($to))->days; $total=(float)$room['rate']*$nights;
                if (has_column($conn, 'bookings', 'room_type')) {
                    $roomName=(string)$room['room_name'];
                    $st=$conn->prepare("INSERT INTO bookings (user_id,room_id,check_in,check_out,guests,room_type,total_amount,status) VALUES (?,?,?,?,?,?,?,'Pending')");
                    $st->bind_param('iissisd',$uid,$roomId,$from,$to,$guests,$roomName,$total);
                } else {
                    $st=$conn->prepare("INSERT INTO bookings (user_id,room_id,check_in,check_out,guests,total_amount,status) VALUES (?,?,?,?,?,?,'Pending')");
                    $st->bind_param('iissid',$uid,$roomId,$from,$to,$guests,$total);
                }
                $st->execute(); $bookingId=$conn->insert_id;
                $conn->commit(); respond(201,['data'=>one($conn,'SELECT id,user_id,room_id,check_in,check_out,guests,total_amount,status,created_at FROM bookings WHERE id=?','i',[$bookingId])]);
            } catch (Throwable $e) { $conn->rollback(); throw $e; }
        }
        auth(true);
        if ($method==='PUT') {
            need_method(['PUT']); if (!$id) respond(400,['error'=>'id is required.']);
            if (isset($input['status'])) {
                $status=$input['status']; $valid=['Pending','Confirmed','Cancelled','Checked-in','Checked-out'];
                if (!in_array($status,$valid,true)) respond(422,['error'=>'Invalid booking status.']);
                $st=$conn->prepare('UPDATE bookings SET status=? WHERE id=?'); $st->bind_param('si',$status,$id); $st->execute();
                if (!$st->affected_rows && !one($conn,'SELECT id FROM bookings WHERE id=?','i',[$id])) respond(404,['error'=>'Booking not found.']);
                respond(200,['data'=>one($conn,'SELECT id,user_id,room_id,check_in,check_out,guests,total_amount,status FROM bookings WHERE id=?','i',[$id])]);
            }
            respond(422,['error'=>'status is required for a booking update.']);
        }
        if ($method==='DELETE') {
            need_method(['DELETE']); if (!$id) respond(400,['error'=>'id is required.']);
            $st=$conn->prepare("UPDATE bookings SET status='Cancelled' WHERE id=?"); $st->bind_param('i',$id); $st->execute();
            if (!$st->affected_rows && !one($conn,'SELECT id FROM bookings WHERE id=?','i',[$id])) respond(404,['error'=>'Booking not found.']); respond(200,['message'=>'Booking cancelled.']);
        }
        need_method(['GET','POST','PUT','DELETE']);
    }

    // 4. Guest records. Account passwords are never returned or accepted.
    if ($resource==='guests') {
        auth(true);
        if ($method==='GET') { $q='SELECT id,username,email,role,created_at FROM users WHERE role="guest"'; $data=$id?rows($conn,$q.' AND id=?','i',[$id]):rows($conn,$q.' ORDER BY id'); if($id&&!$data)respond(404,['error'=>'Guest not found.']); respond(200,['data'=>$data]); }
        if ($method==='PUT') { if(!$id)respond(400,['error'=>'id is required.']); $old=one($conn,'SELECT id FROM users WHERE id=? AND role="guest"','i',[$id]); if(!$old)respond(404,['error'=>'Guest not found.']);
            $username=isset($input['username'])?required_string($input,'username',100):null; $email=isset($input['email'])?filter_var($input['email'],FILTER_VALIDATE_EMAIL):null; if(isset($input['email'])&&!$email)respond(422,['error'=>'Valid email required.']);
            if($username!==null&&$email!==null){$st=$conn->prepare('UPDATE users SET username=?,email=? WHERE id=?');$st->bind_param('ssi',$username,$email,$id);} elseif($username!==null){$st=$conn->prepare('UPDATE users SET username=? WHERE id=?');$st->bind_param('si',$username,$id);} elseif($email!==null){$st=$conn->prepare('UPDATE users SET email=? WHERE id=?');$st->bind_param('si',$email,$id);} else respond(422,['error'=>'username or email must be provided.']);
            $st->execute(); respond(200,['data'=>one($conn,'SELECT id,username,email,role,created_at FROM users WHERE id=?','i',[$id])]); }
        if ($method==='DELETE') { if(!$id)respond(400,['error'=>'id is required.']); $st=$conn->prepare('DELETE FROM users WHERE id=? AND role="guest"');$st->bind_param('i',$id);$st->execute();if(!$st->affected_rows)respond(404,['error'=>'Guest not found or is referenced by existing records.']);respond(200,['message'=>'Guest deleted.']); }
        need_method(['GET','PUT','DELETE']);
    }

    // 6. Payments. Only admins can access payment records; no card/bank credentials are stored.
    if ($resource==='payments') {
        auth(true);
        if($method==='GET'){ $data=$id?rows($conn,'SELECT id,booking_id,amount,payment_method,payment_status,payment_date FROM payments WHERE id=?','i',[$id]):rows($conn,'SELECT id,booking_id,amount,payment_method,payment_status,payment_date FROM payments ORDER BY id DESC'); if($id&&!$data)respond(404,['error'=>'Payment not found.']);respond(200,['data'=>$data]); }
        if($method==='POST'){ $bid=positive_int($input['booking_id']??null,'booking_id');$amt=$input['amount']??null;$pm=required_string($input,'payment_method',50);$ps=$input['payment_status']??'Pending';if(!is_numeric($amt)||(float)$amt<0)respond(422,['error'=>'amount must be non-negative.']);if(!in_array($ps,['Pending','Paid','Failed','Refunded','Cancelled'],true))respond(422,['error'=>'Invalid payment_status.']);if(!one($conn,'SELECT id FROM bookings WHERE id=?','i',[$bid]))respond(404,['error'=>'Booking not found.']);$st=$conn->prepare('INSERT INTO payments (booking_id,amount,payment_method,payment_status) VALUES (?,?,?,?)');$st->bind_param('idss',$bid,$amt,$pm,$ps);$st->execute();respond(201,['data'=>one($conn,'SELECT id,booking_id,amount,payment_method,payment_status,payment_date FROM payments WHERE id=?','i',[$conn->insert_id])]); }
        if($method==='PUT'){if(!$id)respond(400,['error'=>'id is required.']);$old=one($conn,'SELECT * FROM payments WHERE id=?','i',[$id]);if(!$old)respond(404,['error'=>'Payment not found.']);$ps=$input['payment_status']??$old['payment_status'];$pm=$input['payment_method']??$old['payment_method'];$amt=$input['amount']??$old['amount'];if(!in_array($ps,['Pending','Paid','Failed','Refunded','Cancelled'],true)||!is_numeric($amt)||(float)$amt<0)respond(422,['error'=>'Invalid payment fields.']);$st=$conn->prepare('UPDATE payments SET payment_status=?,payment_method=?,amount=? WHERE id=?');$st->bind_param('ssdi',$ps,$pm,$amt,$id);$st->execute();respond(200,['data'=>one($conn,'SELECT id,booking_id,amount,payment_method,payment_status,payment_date FROM payments WHERE id=?','i',[$id])]);}
        if($method==='DELETE'){if(!$id)respond(400,['error'=>'id is required.']);$st=$conn->prepare('DELETE FROM payments WHERE id=?');$st->bind_param('i',$id);$st->execute();if(!$st->affected_rows)respond(404,['error'=>'Payment not found.']);respond(200,['message'=>'Payment deleted.']);} need_method(['GET','POST','PUT','DELETE']);
    }

    // 8. Staff records.
    if($resource==='staff'){auth(true);if($method==='GET'){$d=$id?rows($conn,'SELECT id,user_id,full_name,position,contact_number FROM staff WHERE id=?','i',[$id]):rows($conn,'SELECT id,user_id,full_name,position,contact_number FROM staff ORDER BY id');if($id&&!$d)respond(404,['error'=>'Staff record not found.']);respond(200,['data'=>$d]);}
        if($method==='POST'){$name=required_string($input,'full_name',150);$pos=$input['position']??null;$phone=$input['contact_number']??null;$uid=isset($input['user_id'])?positive_int($input['user_id'],'user_id'):null;$st=$conn->prepare('INSERT INTO staff(user_id,full_name,position,contact_number) VALUES(?,?,?,?)');$st->bind_param('isss',$uid,$name,$pos,$phone);$st->execute();respond(201,['data'=>one($conn,'SELECT id,user_id,full_name,position,contact_number FROM staff WHERE id=?','i',[$conn->insert_id])]);}
        if($method==='PUT'){if(!$id)respond(400,['error'=>'id is required.']);$old=one($conn,'SELECT * FROM staff WHERE id=?','i',[$id]);if(!$old)respond(404,['error'=>'Staff record not found.']);$name=isset($input['full_name'])?required_string($input,'full_name',150):$old['full_name'];$pos=$input['position']??$old['position'];$phone=$input['contact_number']??$old['contact_number'];$st=$conn->prepare('UPDATE staff SET full_name=?,position=?,contact_number=? WHERE id=?');$st->bind_param('sssi',$name,$pos,$phone,$id);$st->execute();respond(200,['data'=>one($conn,'SELECT id,user_id,full_name,position,contact_number FROM staff WHERE id=?','i',[$id])]);}
        if($method==='DELETE'){if(!$id)respond(400,['error'=>'id is required.']);$st=$conn->prepare('DELETE FROM staff WHERE id=?');$st->bind_param('i',$id);$st->execute();if(!$st->affected_rows)respond(404,['error'=>'Staff record not found.']);respond(200,['message'=>'Staff deleted.']);}need_method(['GET','POST','PUT','DELETE']);}

    // 9. Reports. Aggregate summaries and filtered booking rows.
    if($resource==='reports'){auth(true);need_method(['GET']);$from=$_GET['from']??null;$to=$_GET['to']??null;if($from!==null&&!date_valid($from)||$to!==null&&!date_valid($to))respond(422,['error'=>'from/to must be YYYY-MM-DD.']);$where='';$types='';$vals=[];if($from){$where.=' AND check_in>=?';$types.='s';$vals[]=$from;}if($to){$where.=' AND check_in<=?';$types.='s';$vals[]=$to;}$data=rows($conn,"SELECT id,room_id,user_id,check_in,check_out,total_amount,status FROM bookings WHERE 1=1$where ORDER BY check_in DESC",$types,$vals);$summary=one($conn,"SELECT COUNT(*) AS bookings, COALESCE(SUM(CASE WHEN LOWER(status) NOT IN ('cancelled') THEN total_amount ELSE 0 END),0) AS revenue, SUM(CASE WHEN LOWER(status)='pending' THEN 1 ELSE 0 END) AS pending FROM bookings WHERE 1=1$where",$types,$vals);respond(200,['summary'=>$summary,'data'=>$data]);}

    // 10. Notifications/messages. Existing messages table stores user_id, message and status.
    if($resource==='notifications') { $uid=auth();if($method==='GET'){ $admin=in_array(role(),['admin','administrator','staff'],true);$d=$admin?rows($conn,'SELECT id,user_id,message,status,created_at FROM messages ORDER BY id DESC'):rows($conn,'SELECT id,user_id,message,status,created_at FROM messages WHERE user_id=? ORDER BY id DESC','i',[$uid]);respond(200,['data'=>$d]);}
        if($method==='POST'){ $message=required_string($input,'message',5000);$owner=$uid;$st=$conn->prepare("INSERT INTO messages(user_id,message,status) VALUES(?,?,'Unread')");$st->bind_param('is',$owner,$message);$st->execute();respond(201,['data'=>one($conn,'SELECT id,user_id,message,status,created_at FROM messages WHERE id=?','i',[$conn->insert_id])]);}
        auth(true);if($method==='PUT'){if(!$id)respond(400,['error'=>'id is required.']);$status=$input['status']??'';if(!in_array($status,['Unread','Read'],true))respond(422,['error'=>'status must be Unread or Read.']);$st=$conn->prepare('UPDATE messages SET status=? WHERE id=?');$st->bind_param('si',$status,$id);$st->execute();if(!$st->affected_rows&&!one($conn,'SELECT id FROM messages WHERE id=?','i',[$id]))respond(404,['error'=>'Notification not found.']);respond(200,['data'=>one($conn,'SELECT id,user_id,message,status,created_at FROM messages WHERE id=?','i',[$id])]);}need_method(['GET','POST','PUT']);}

    respond(404,['error'=>'Unknown API resource.']);
} catch (mysqli_sql_exception $e) {
    error_log('Mariden API database error: '.$e->getMessage());
    $code = $e->getCode() === 1062 ? 409 : ($e->getCode() === 1451 ? 409 : 500);
    respond($code,['error'=>$code===409?'Record conflicts with existing data.':'Database operation failed.']);
} catch (Throwable $e) {
    error_log('Mariden API error: '.$e->getMessage());
    respond(500,['error'=>'Internal server error.']);
}
