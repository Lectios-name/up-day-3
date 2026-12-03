<?php
class Task {
    public $id;
    public $title;
    public $done = false;   // по умолчанию задача не выполнена
    public $priority = "normal";
    public $createdAt = "";

    public function __construct($id, $title, $priority = "normal") {
        $this->id        = $id;
        $this->title     = $title;
        $this->priority  = $priority;
        $this->createdAt = date("d.m.Y H:i");
    }

    // Переключить статус "выполнено / не выполнено"
    public function toggle() {
        $this->done = !$this->done;
    }
    public function isImportant() {
        return $this->priority === "important";
    }

    // Превратить объект в массив (нужно для сохранения в JSON)
    public function toArray() {
        return [
            "id"    => $this->id,
            "title" => $this->title,
            "done"  => $this->done,
            "priority"  => $this->priority,
            "createdAt" => $this->createdAt,
        ];
    }

    // Восстановить объект из массива (статический метод-фабрика)
    public static function fromArray($a) {
        $task = new Task($a["id"], $a["title"]);
        $task->done = $a["done"];
        $task->priority  = $a["priority"] ?? "normal";
        $task->createdAt = $a["createdAt"] ?? "—";
        return $task;
    }
}

class TaskList {
    private $tasks = [];
    private $file = "tasks.json";

    public function add(Task $t) {
        $this->tasks[] = $t;
    }

    public function all() {
        return $this->tasks;
    }

    public function nextId() {
        $max = 0;
        foreach ($this->tasks as $t) {
            if ($t->id > $max) $max = $t->id;
        }
        return $max + 1;
    }

    public function find($id) {
        foreach ($this->tasks as $t) {
            if ($t->id === $id) return $t;
        }
        return null;
    }

    public function remove($id) {
        $this->tasks = array_values(array_filter(
            $this->tasks,
            fn($t) => $t->id !== $id
        ));
    }

    // Пункт 2: подсчёт выполненных
    public function countDone() {
        $count = 0;
        foreach ($this->tasks as $t) {
            if ($t->done) $count++;
        }
        return $count;
    }

    // Пункт 3: фильтрация
    public function filter($mode) {
        switch ($mode) {
            case "active":
                return array_values(array_filter($this->tasks, fn($t) => !$t->done));
            case "done":
                return array_values(array_filter($this->tasks, fn($t) => $t->done));
            case "all":
            default:
                return $this->tasks;
        }
    }

    // Пункт 4: сортировка
    public function sort() {
        usort($this->tasks, function ($a, $b) {
            // Выполненные всегда внизу
            if ($a->done !== $b->done) {
                return $a->done ? 1 : -1;
            }
            // Среди невыполненных — важные выше
            if (!$a->done && !$b->done) {
                if ($a->priority !== $b->priority) {
                    return $a->priority === "important" ? -1 : 1;
                }
            }
            return 0;
        });
    }

    public function save() {
        $data = [];
        foreach ($this->tasks as $t) {
            $data[] = $t->toArray();
        }
        file_put_contents(
            $this->file,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );
    }

    public function load() {
        if (!file_exists($this->file)) return;
        $data = json_decode(file_get_contents($this->file), true);
        foreach ($data ?? [] as $a) {
            $this->tasks[] = Task::fromArray($a);
        }
    }
}
$list = new TaskList();
$list->load();

// 1. Добавление задачи (форма отправлена методом POST)
if (isset($_POST["title"]) && trim($_POST["title"]) !== "") {
    $title = trim($_POST["title"]);
    $priority = isset($_POST["priority"]) ? $_POST["priority"] : "normal";

    $list->add(new Task($list->nextId(), $title, $priority));
    $list->sort();
    $list->save();
    header("Location: task1.php");
    exit;
}

// 2. Переключение статуса (ссылка ?toggle=ID)
if (isset($_GET["toggle"])) {
    $task = $list->find((int)$_GET["toggle"]);
    if ($task) {
        $task->toggle();
        $list->sort();
        $list->save();
    }
    header("Location: task1.php");
    exit;
}


// 3. Удаление (ссылка ?delete=ID)
if (isset($_GET["delete"])) {
    $list->remove((int)$_GET["delete"]);
    $list->save();
    header("Location: task1.php");
    exit;
}


$currentFilter = $_GET["filter"] ?? "all";
$tasksToShow = $list->filter($currentFilter);

$total = count($list->all());
$done = $list->countDone();
$active = $total - $done;
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мой список задач</title>
    <style>
        body { font-family: sans-serif; max-width: 600px; margin: 30px auto; }
        .done { text-decoration: line-through; color: gray; }
        li { margin: 6px 0; }
        a { color: #047857; text-decoration: none; margin-left: 8px; }
        .date { color: gray; font-size: 12px; display: block; }
    </style>
</head>
<body>

<h1>Мой список задач</h1>

<!-- Пункт 2: Счётчик -->
<p>Всего задач: <?= $total ?>, выполнено: <?= $done ?>, осталось: <?= $active ?></p>

<!-- Форма добавления с приоритетом (пункт 1) -->
<form method="post">
    <input type="text" name="title" placeholder="Новая задача..." required>
    <select name="priority">
        <option value="normal">Обычный</option>
        <option value="important">Важный</option>
    </select>
    <button type="submit">Добавить</button>
</form>

<!-- Пункт 3: Фильтр -->
<p>
    <a href="?filter=all">Все</a> |
    <a href="?filter=active">Активные</a> |
    <a href="?filter=done">Выполненные</a>
</p>

<ul>
<?php foreach ($tasksToShow as $t): ?>
    <li class="<?= $t->done ? "done" : "" ?>">
        <?php if ($t->priority === "important"): ?>🔥<?php endif; ?>
        <?= htmlspecialchars($t->title) ?>
        <span class="date"><?= htmlspecialchars($t->createdAt) ?></span>
        <a href="?toggle=<?= $t->id ?>">✓</a>
        <a href="?delete=<?= $t->id ?>">✖</a>
    </li>
<?php endforeach; ?>
</ul>

<?php if (count($tasksToShow) === 0): ?>
    <p>Пока задач нет. Добавьте первую!</p>
<?php endif; ?>

</body>
</html>