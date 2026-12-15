
<?php
session_start();
require_once "database.php";

// โหลด Dompdf
require_once __DIR__ . "/vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;

date_default_timezone_set("Asia/Bangkok");

// ตรวจสอบการเข้าสู่ระบบ
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["role"])) {
    header("Location: index.php");
    exit;
}

// รับรหัสรายการจอง
$bookingId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$bookingId || $bookingId <= 0) {
    exit("ไม่พบรายการสัญญาที่ต้องการ");
}

try {

    // ดึงข้อมูลการจอง ผู้เช่า และห้องพัก
    $stmt = $conn->prepare("
        SELECT
            b.id,
            b.status,
            b.lease_start_date,
            b.lease_end_date,
            b.booking_date,
            u.id AS user_id,
            u.fullname,
            u.username,
            r.room_number,
            r.room_type,
            r.price
        FROM bookings b
        INNER JOIN users u ON b.user_id = u.id
        INNER JOIN rooms r ON b.room_id = r.id
        WHERE b.id = ?
        LIMIT 1
    ");

    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        exit("ไม่พบข้อมูลสัญญา");
    }

    // ตรวจสอบสิทธิ์การเข้าถึง
    $isAdmin = $_SESSION["role"] === "admin";
    $isOwner = (
        $_SESSION["role"] === "tenant" &&
        (int)$_SESSION["user_id"] === (int)$booking["user_id"]
    );

    if (!$isAdmin && !$isOwner) {
        http_response_code(403);
        exit("คุณไม่มีสิทธิ์เข้าถึงสัญญานี้");
    }

    // ต้องเป็นรายการที่อนุมัติแล้ว
    if (
        $booking["status"] !== "อนุมัติแล้ว" ||
        empty($booking["lease_start_date"]) ||
        empty($booking["lease_end_date"])
    ) {
        exit("รายการนี้ยังไม่มีสัญญาเช่าที่ได้รับอนุมัติ");
    }

    // ตรวจสอบความถูกต้องของวันที่
    $startDate = DateTime::createFromFormat(
        "!Y-m-d",
        $booking["lease_start_date"]
    );

    $endDate = DateTime::createFromFormat(
        "!Y-m-d",
        $booking["lease_end_date"]
    );

    if (
        !$startDate ||
        !$endDate ||
        $endDate <= $startDate ||
        $startDate->format("Y-m-d") !== $booking["lease_start_date"] ||
        $endDate->format("Y-m-d") !== $booking["lease_end_date"]
    ) {
        exit("วันที่ในสัญญาไม่ถูกต้อง");
    }

    // ป้องกัน HTML Injection
    function e($value) {
        return htmlspecialchars(
            (string)$value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            "UTF-8"
        );
    }

    // แปลงวันที่เป็นภาษาไทย พ.ศ.
    function thaiDate($date) {

        $timestamp = strtotime($date);

        if ($timestamp === false) {
            return "-";
        }

        $months = [
            1 => "มกราคม",
            2 => "กุมภาพันธ์",
            3 => "มีนาคม",
            4 => "เมษายน",
            5 => "พฤษภาคม",
            6 => "มิถุนายน",
            7 => "กรกฎาคม",
            8 => "สิงหาคม",
            9 => "กันยายน",
            10 => "ตุลาคม",
            11 => "พฤศจิกายน",
            12 => "ธันวาคม"
        ];

        $day = date("j", $timestamp);
        $month = $months[(int)date("n", $timestamp)];
        $year = (int)date("Y", $timestamp) + 543;

        return $day . " " . $month . " พ.ศ. " . $year;
    }

    // เตรียมข้อมูล
    $fullname = e($booking["fullname"]);
    $roomNumber = e($booking["room_number"]);
    $roomType = e($booking["room_type"]);

    $price = number_format((float)$booking["price"], 2);

    $startThai = thaiDate($booking["lease_start_date"]);
    $endThai = thaiDate($booking["lease_end_date"]);

    $contractNumber = "DMRP-" . str_pad(
        (string)$booking["id"],
        5,
        "0",
        STR_PAD_LEFT
    );

    $createdDate = thaiDate(date("Y-m-d"));

    // กำหนดตำแหน่งฟอนต์
    $fontRegular = __DIR__ . "/fonts/tahoma.ttf";
    $fontBold = __DIR__ . "/fonts/tahomabd.ttf";

    if (!file_exists($fontRegular) || !file_exists($fontBold)) {
        exit(
            "ไม่พบไฟล์ฟอนต์ภาษาไทย กรุณาตรวจสอบโฟลเดอร์ fonts " .
            "และไฟล์ tahoma.ttf กับ tahomabd.ttf"
        );
    }

    // ตั้งค่า Dompdf
    $options = new Options();
    $options->set("isRemoteEnabled", false);
    $options->set("isHtml5ParserEnabled", true);
    $options->set("defaultFont", "Tahoma");
    $options->setChroot(__DIR__);

    $dompdf = new Dompdf($options);

    // เนื้อหาสัญญา
    $html = '
    <!DOCTYPE html>
    <html lang="th">
    <head>
        <meta charset="UTF-8">

        <style>

            @font-face {
                font-family: "Tahoma";
                font-style: normal;
                font-weight: normal;
                src: url("' . $fontRegular . '") format("truetype");
            }

            @font-face {
                font-family: "Tahoma";
                font-style: normal;
                font-weight: bold;
                src: url("' . $fontBold . '") format("truetype");
            }

            @page {
                margin: 35px 48px;
            }

            body {
                font-family: "Tahoma", sans-serif;
                font-size: 13px;
                line-height: 1.8;
                color: #263445;
            }

            .header {
                text-align: center;
                border-bottom: 2px solid #e58a22;
                padding-bottom: 16px;
                margin-bottom: 22px;
            }

            .logo {
                font-size: 25px;
                font-weight: bold;
                color: #e58a22;
                letter-spacing: 2px;
            }

            .subtitle {
                font-size: 11px;
                color: #7b8492;
            }

            h1 {
                text-align: center;
                font-size: 21px;
                margin: 15px 0 5px;
            }

            .contract-no {
                text-align: center;
                color: #7b8492;
                font-size: 11px;
                margin-bottom: 20px;
            }

            .intro {
                text-indent: 35px;
                margin-bottom: 15px;
                text-align: justify;
            }

            .section-title {
                font-weight: bold;
                margin-top: 13px;
                margin-bottom: 4px;
                color: #263445;
            }

            .detail-table {
                width: 100%;
                border-collapse: collapse;
                margin: 10px 0 15px;
            }

            .detail-table td {
                padding: 7px 9px;
                border: 1px solid #e3e7ec;
            }

            .detail-table td:first-child {
                width: 35%;
                background: #f8fafc;
                font-weight: bold;
            }

            .clause {
                margin: 5px 0;
                text-align: justify;
            }

            .signature-table {
                width: 100%;
                margin-top: 38px;
                text-align: center;
            }

            .signature-table td {
                width: 50%;
                vertical-align: top;
                padding: 10px;
            }

            .signature-line {
                margin-top: 55px;
                border-top: 1px solid #263445;
                padding-top: 7px;
            }

            .footer {
                margin-top: 30px;
                padding-top: 10px;
                border-top: 1px solid #e3e7ec;
                text-align: center;
                font-size: 10px;
                color: #8993a1;
            }

        </style>
    </head>

    <body>

        <div class="header">
            <div class="logo">DMRP</div>
            <div class="subtitle">
                DORMITORY MANAGEMENT AND MAINTENANCE REQUEST PLATFORM
            </div>
        </div>

        <h1>สัญญาเช่าห้องพัก</h1>

        <div class="contract-no">
            เลขที่สัญญา ' . e($contractNumber) . '
        </div>

        <p class="intro">
            สัญญาฉบับนี้จัดทำขึ้นเพื่อบันทึกข้อตกลงการเช่าห้องพัก
            ระหว่างผู้ดูแลหอพักกับผู้เช่าตามรายละเอียดและเงื่อนไข
            ที่ระบุไว้ในเอกสารฉบับนี้
        </p>

        <div class="section-title">1. ข้อมูลผู้เช่าและห้องพัก</div>

        <table class="detail-table">

            <tr>
                <td>ชื่อผู้เช่า</td>
                <td>' . $fullname . '</td>
            </tr>

            <tr>
                <td>หมายเลขห้องพัก</td>
                <td>' . $roomNumber . '</td>
            </tr>

            <tr>
                <td>ประเภทห้องพัก</td>
                <td>' . $roomType . '</td>
            </tr>

            <tr>
                <td>ค่าเช่าต่อเดือน</td>
                <td>' . e($price) . ' บาท</td>
            </tr>

            <tr>
                <td>วันเริ่มต้นสัญญา</td>
                <td>' . e($startThai) . '</td>
            </tr>

            <tr>
                <td>วันสิ้นสุดสัญญา</td>
                <td>' . e($endThai) . '</td>
            </tr>

        </table>

        <div class="section-title">2. ระยะเวลาการเช่า</div>

        <p class="clause">
            ผู้เช่าตกลงเช่าห้องพักตามหมายเลขห้องที่ระบุไว้
            โดยมีระยะเวลาตั้งแต่วันที่ ' . e($startThai) . '
            ถึงวันที่ ' . e($endThai) . '
            ตามวันที่ได้รับการอนุมัติจากผู้ดูแลหอพัก
        </p>

        <div class="section-title">3. ค่าเช่าและการชำระเงิน</div>

        <p class="clause">
            ผู้เช่าตกลงชำระค่าเช่าห้องพักในอัตราเดือนละ
            ' . e($price) . ' บาท
            โดยชำระตามกำหนดและช่องทางที่ผู้ดูแลหอพักแจ้งให้ทราบ
        </p>

        <div class="section-title">4. การดูแลรักษาห้องพัก</div>

        <p class="clause">
            ผู้เช่าตกลงดูแลรักษาห้องพักและทรัพย์สินภายในห้อง
            ใช้งานอย่างเหมาะสม และรับผิดชอบต่อความเสียหาย
            ที่เกิดจากการกระทำของตนตามข้อตกลงที่เกี่ยวข้อง
        </p>

        <div class="section-title">5. การใช้ห้องพัก</div>

        <p class="clause">
            ผู้เช่าตกลงใช้ห้องพักเพื่อการอยู่อาศัย
            ไม่ใช้ห้องพักเพื่อกิจกรรมที่ผิดกฎหมาย
            และไม่ให้บุคคลอื่นเช่าช่วงโดยไม่ได้รับอนุญาต
            จากผู้ดูแลหอพัก
        </p>

        <div class="section-title">6. การสิ้นสุดสัญญา</div>

        <p class="clause">
            เมื่อครบกำหนดสัญญา ผู้เช่าต้องดำเนินการคืนห้องพัก
            และทรัพย์สินที่เกี่ยวข้องตามเงื่อนไขของหอพัก
            หากต้องการต่อสัญญาให้แจ้งผู้ดูแลหอพักล่วงหน้า
            เพื่อพิจารณาตกลงร่วมกัน
        </p>

        <div class="section-title">7. ข้อตกลงเพิ่มเติม</div>

        <p class="clause">
            รายละเอียดอื่นที่ไม่ได้ระบุไว้ในเอกสารฉบับนี้
            ให้เป็นไปตามข้อตกลงเพิ่มเติมระหว่างผู้เช่า
            และผู้ดูแลหอพัก โดยควรจัดทำเป็นลายลักษณ์อักษร
        </p>

        <p class="intro" style="margin-top:20px;">
            คู่สัญญาได้อ่านและเข้าใจรายละเอียดในสัญญาฉบับนี้แล้ว
            และยินยอมลงลายมือชื่อเพื่อเป็นหลักฐานในการทำสัญญา
        </p>

        <table class="signature-table">

            <tr>

                <td>
                    ผู้ให้เช่า / ผู้ดูแลหอพัก

                    <div class="signature-line">
                        (........................................)
                    </div>

                    วันที่ ........../........../..........
                </td>

                <td>
                    ผู้เช่า

                    <div class="signature-line">
                        (' . $fullname . ')
                    </div>

                    วันที่ ........../........../..........
                </td>

            </tr>

        </table>

        <div class="footer">
            เอกสารสัญญาเช่าจัดทำจากระบบ DMRP
            | วันที่สร้างเอกสาร ' . e($createdDate) . '
        </div>

    </body>
    </html>
    ';

    // สร้าง PDF
    $dompdf->loadHtml($html, "UTF-8");
    $dompdf->setPaper("A4", "portrait");
    $dompdf->render();

    // แสดง PDF ในเบราว์เซอร์
    $dompdf->stream(
        "contract_" . $bookingId . ".pdf",
        ["Attachment" => false]
    );

    exit;

} catch (Throwable $e) {

    error_log("Contract PDF Error: " . $e->getMessage());

    http_response_code(500);
    exit("เกิดข้อผิดพลาดในการสร้าง PDF กรุณาตรวจสอบการตั้งค่าฟอนต์และ Dompdf");
}
