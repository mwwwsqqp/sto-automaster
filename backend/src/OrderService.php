<?php
declare(strict_types=1);

final class OrderService
{
    public function __construct(private PDO $pdo) {}

    /**
     * Валідує запит, рахує суму НА СЕРВЕРІ (ціни з БД, не з клієнта) і зберігає запис.
     * @return array{errors?: array<string,string>, order?: array<string,mixed>}
     */
    public function create(array $input): array
    {
        $errors = [];

        $name = trim((string) ($input['name'] ?? ''));
        if (mb_strlen($name) < 2 || !preg_match('/^[\p{L}\s\'’-]+$/u', $name)) {
            $errors['name'] = 'Вкажіть ім’я (лише літери, мінімум 2).';
        }
        $phone = trim((string) ($input['phone'] ?? ''));
        if (!preg_match('/^(380\d{9}|0\d{9})$/', preg_replace('/\D/', '', $phone))) {
            $errors['phone'] = 'Некоректний номер телефону.';
        }
        $car = trim((string) ($input['car'] ?? ''));
        if (mb_strlen($car) < 2) {
            $errors['car'] = 'Вкажіть марку й модель авто.';
        }
        $date = (string) ($input['date'] ?? '');
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            $errors['date'] = 'Некоректна дата.';
        } elseif ($date < date('Y-m-d')) {
            $errors['date'] = 'Дата не може бути в минулому.';
        }
        $time = (string) ($input['time'] ?? '');
        if (!preg_match('/^(09|1[0-6]):00$/', $time) && $time !== '17:00') {
            $errors['time'] = 'Оберіть час з 09:00 до 17:00.';
        }
        $comment = mb_substr(trim((string) ($input['comment'] ?? '')), 0, 500);

        $lines = $input['items'] ?? null;
        $qtyById = [];
        if (!is_array($lines) || count($lines) === 0) {
            $errors['items'] = 'Кошик порожній.';
        } else {
            foreach ($lines as $line) {
                $id = $line['id'] ?? null;
                $qty = $line['qty'] ?? null;
                if (!is_int($id) || !is_int($qty) || $qty < 1 || $qty > 99) {
                    $errors['items'] = 'Некоректні позиції кошика.';
                    break;
                }
                $qtyById[$id] = ($qtyById[$id] ?? 0) + $qty;
            }
        }

        $promo = strtoupper(trim((string) ($input['promo'] ?? '')));
        $percent = 0;
        if ($promo !== '') {
            $stmt = $this->pdo->prepare('SELECT percent FROM promo_codes WHERE code = :c');
            $stmt->execute([':c' => $promo]);
            $found = $stmt->fetchColumn();
            if ($found === false) {
                $errors['promo'] = 'Такого промокоду не існує.';
            } else {
                $percent = (int) $found;
            }
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        $priced = [];
        $subtotal = 0;
        $find = $this->pdo->prepare('SELECT id, price FROM services WHERE id = :id');
        foreach ($qtyById as $id => $qty) {
            $find->execute([':id' => $id]);
            $row = $find->fetch();
            if (!$row) {
                return ['errors' => ['items' => "Послуги #$id не існує."]];
            }
            $priced[] = [$id, $qty, (int) $row['price']];
            $subtotal += $qty * (int) $row['price'];
        }
        $discount = (int) round($subtotal * $percent / 100);
        $total = $subtotal - $discount;

        $this->pdo->beginTransaction();
        try {
            $number = random_int(100000, 999999);
            $check = $this->pdo->prepare('SELECT 1 FROM orders WHERE number = :n');
            while (true) { // унікальний номер запису
                $check->execute([':n' => $number]);
                if (!$check->fetchColumn()) break;
                $number = random_int(100000, 999999);
            }
            $this->pdo->prepare(
                'INSERT INTO orders (number, name, phone, car, visit_date, visit_time, comment, promo, subtotal, discount, total)
                 VALUES (:number, :name, :phone, :car, :date, :time, :comment, :promo, :subtotal, :discount, :total)'
            )->execute([
                ':number' => $number, ':name' => $name, ':phone' => $phone, ':car' => $car,
                ':date' => $date, ':time' => $time, ':comment' => $comment,
                ':promo' => $promo !== '' ? $promo : null,
                ':subtotal' => $subtotal, ':discount' => $discount, ':total' => $total,
            ]);
            $orderId = (int) $this->pdo->lastInsertId();
            $ins = $this->pdo->prepare(
                'INSERT INTO order_items (order_id, service_id, qty, price) VALUES (:o, :s, :q, :p)'
            );
            foreach ($priced as [$id, $qty, $price]) {
                $ins->execute([':o' => $orderId, ':s' => $id, ':q' => $qty, ':p' => $price]);
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return ['order' => [
            'number' => $number, 'name' => $name, 'date' => $date, 'time' => $time,
            'subtotal' => $subtotal, 'discount' => $discount, 'total' => $total,
        ]];
    }
}
