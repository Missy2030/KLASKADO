<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit(); }

$user_id = $_SESSION['user_id'];
$filter  = $_GET['filter'] ?? 'all';
$search  = trim($_GET['q'] ?? '');

try {
    // GROUP BY course_id pour éliminer les doublons de user_progress
    $sql = "SELECT c.id, c.title, c.subject, c.grade_level, c.media_type,
                   MAX(up.completed) as completed,
                   MAX(up.quiz_score) as quiz_score,
                   MAX(up.quiz_completed) as quiz_completed,
                   MAX(up.listened_time) as listened_time,
                   MAX(up.updated_at) as last_activity
            FROM courses c
            JOIN user_progress up ON c.id=up.course_id AND up.user_id=?
            WHERE c.is_active=1";
    $params = [$user_id];
    if ($filter === 'completed')   $sql .= " AND up.completed=1";
    elseif ($filter === 'in_progress') $sql .= " AND up.completed=0";
    if ($search) { $sql .= " AND (c.title LIKE ? OR c.subject LIKE ?)"; $params[]="%$search%"; $params[]="%$search%"; }
    $sql .= " GROUP BY c.id, c.title, c.subject, c.grade_level, c.media_type ORDER BY last_activity DESC";
    $stmt = $pdo->prepare($sql); $stmt->execute($params);
    $courses = $stmt->fetchAll();

    // Compter les cours UNIQUES par statut (toujours sans filtre pour les stats)
    $statsQ = $pdo->prepare("SELECT MAX(up.completed) as completed, c.id
        FROM courses c JOIN user_progress up ON c.id=up.course_id AND up.user_id=?
        WHERE c.is_active=1 GROUP BY c.id");
    $statsQ->execute([$user_id]);
    $allRows   = $statsQ->fetchAll();
    $total     = count($allRows);
    $completed = count(array_filter($allRows, fn($r)=>$r['completed']));
    $in_progress = $total - $completed;
} catch (Exception $e) { $courses=[]; $total=$completed=$in_progress=0; }

$icons=['français'=>'📝','francais'=>'📝','maths'=>'🔢','english'=>'🗣️','anglais'=>'🗣️',
        'svt'=>'🧬','physique'=>'⚛️','histoire'=>'📚','philosophie'=>'🤔','philosophy'=>'🤔','pct'=>'💻'];

$page_title = "Mes cours — WaveTalk Édu"; $active_page='courses'; $depth='../';
include '../includes/navbar.php';
?>
<style>
.mc-header{background:var(--g-hero);padding:36px 28px 28px;border-bottom:1px solid var(--border)}
.mc-header-in{max-width:960px;margin:0 auto}
.mc-title{display:flex;align-items:center;gap:14px;margin-bottom:6px}
.mc-title h1{font-size:1.8rem;font-weight:800}
.mc-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:24px}
.mcs-card{background:var(--card);border:1px solid var(--border);border-radius:var(--r-xl);padding:18px 20px;display:flex;align-items:center;gap:14px}
.mcs-ico{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;color:white;flex-shrink:0}
.mcs-val{font-size:1.6rem;font-weight:800;color:var(--txt);line-height:1}
.mcs-lbl{font-size:0.75rem;font-weight:700;color:var(--txt4);text-transform:uppercase;letter-spacing:.05em;margin-top:2px}

.mc-body{max-width:960px;margin:0 auto;padding:24px 28px}
.mc-toolbar{display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;align-items:center}
.mc-search{flex:1;min-width:200px;display:flex;align-items:center;gap:0;background:var(--card);border:1.5px solid var(--border);border-radius:var(--r-full);overflow:hidden;transition:border-color .2s}
.mc-search:focus-within{border-color:var(--primary)}
.mc-search input{flex:1;border:none;background:transparent;padding:9px 16px;font-size:0.88rem;color:var(--txt);outline:none}
.mc-search button{background:var(--primary);color:white;border:none;padding:9px 16px;cursor:pointer;font-size:0.88rem}
.filter-tabs{display:flex;gap:6px;flex-wrap:wrap}
.ftab{padding:7px 16px;border-radius:var(--r-full);font-size:0.82rem;font-weight:700;text-decoration:none;border:1.5px solid var(--border);color:var(--txt3);background:var(--card);transition:all .2s;white-space:nowrap}
.ftab.active{background:var(--primary);color:white;border-color:var(--primary)}
.ftab:hover:not(.active){border-color:var(--primary);color:var(--primary)}
.mc-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px}
.mc-card{background:var(--card);border:1.5px solid var(--border);border-radius:var(--r-xl);overflow:hidden;transition:all .2s}
.mc-card:hover{border-color:var(--primary);box-shadow:var(--s-hover);transform:translateY(-2px)}
.mc-card-prog{height:5px;background:var(--bg)}
.mc-card-prog-fill{height:100%;border-radius:0;transition:width .6s}
.mc-card-body{padding:16px}
.mc-ico-row{display:flex;align-items:flex-start;gap:10px;margin-bottom:10px}
.mc-ico{width:40px;height:40px;border-radius:10px;background:var(--primary-bg);display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0}
.mc-ctitle{font-weight:800;color:var(--txt);font-size:0.9rem;line-height:1.3;margin-bottom:3px}
.mc-cmeta{font-size:0.75rem;color:var(--txt4)}
.mc-status-row{display:flex;justify-content:space-between;align-items:center;margin:10px 0}
.badge-done{background:#d1fae5;color:#065f46;padding:3px 10px;border-radius:var(--r-full);font-size:0.72rem;font-weight:800}
.badge-wip{background:#fef3c7;color:#92400e;padding:3px 10px;border-radius:var(--r-full);font-size:0.72rem;font-weight:800}
.mc-type{font-size:0.7rem;color:var(--txt4)}
@media(max-width:640px){.mc-stats{grid-template-columns:1fr 1fr}.mc-toolbar{flex-direction:column;align-items:stretch}}
</style>

<div class="mc-header">
<div class="mc-header-in">
    <div class="mc-title"><span style="font-size:2rem">📚</span><h1>Mes cours</h1></div>
    <p style="color:var(--txt3);font-size:0.88rem">Vos cours en cours et terminés</p>
    <div class="mc-stats">
        <div class="mcs-card"><div class="mcs-ico" style="background:linear-gradient(135deg,#3a5f8b,#2563eb)"><i class="fas fa-book"></i></div><div><div class="mcs-val"><?php echo $total;?></div><div class="mcs-lbl">Cours consultés</div></div></div>
        <div class="mcs-card"><div class="mcs-ico" style="background:linear-gradient(135deg,#10b981,#0d9488)"><i class="fas fa-check-circle"></i></div><div><div class="mcs-val"><?php echo $completed;?></div><div class="mcs-lbl">Terminés</div></div></div>
        <div class="mcs-card"><div class="mcs-ico" style="background:linear-gradient(135deg,#f59e0b,#f97316)"><i class="fas fa-spinner"></i></div><div><div class="mcs-val"><?php echo $in_progress;?></div><div class="mcs-lbl">En cours</div></div></div>
    </div>
</div>
</div>

<div class="mc-body">
    <!-- Toolbar: recherche + filtres -->
    <div class="mc-toolbar">
        <form method="GET" class="mc-search" style="flex:1;min-width:220px">
            <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter);?>">
            <input type="text" name="q" placeholder="Rechercher dans mes cours..." value="<?php echo htmlspecialchars($search);?>" autocomplete="off">
            <button type="submit"><i class="fas fa-search"></i></button>
        </form>
        <div class="filter-tabs">
            <?php foreach(['all'=>'Tous','in_progress'=>'En cours','completed'=>'Terminés'] as $k=>$label):
                $url="?filter=$k".($search?"&q=".urlencode($search):"");?>
            <a href="<?php echo $url;?>" class="ftab <?php echo $filter===$k?'active':'';?>"><?php echo $label;?></a>
            <?php endforeach;?>
        </div>
    </div>

    <?php if($search):?>
    <p style="font-size:0.85rem;color:var(--txt4);margin-bottom:16px">
        <?php echo count($courses);?> résultat(s) pour « <strong style="color:var(--txt)"><?php echo htmlspecialchars($search);?></strong> »
        — <a href="?filter=<?php echo $filter;?>" style="color:var(--primary)">Effacer</a>
    </p>
    <?php endif;?>

    <?php if(empty($courses)):?>
    <div style="text-align:center;padding:60px 20px;color:var(--txt4)">
        <div style="font-size:3rem;margin-bottom:14px"><?php echo $search?'🔍':'📚';?></div>
        <h3 style="margin-bottom:8px;color:var(--txt)"><?php echo $search?'Aucun résultat':'Aucun cours ici';?></h3>
        <p><?php echo $search?'Essayez un autre terme.':'Explorez le catalogue pour commencer.';?></p>
        <?php if(!$search):?><a href="../category.php" class="wt-btn wt-btn-primary" style="margin-top:16px;display:inline-flex">Explorer les cours</a><?php endif;?>
    </div>
    <?php else:?>
    <div class="mc-grid">
        <?php foreach($courses as $c):
            $icon = $icons[strtolower($c['subject']??'')] ?? '📖';
            $isAudio = ($c['media_type']==='audio');
            $pct  = $c['completed'] ? 100 : min(88, intval(($c['listened_time']??0)/300*100));
            $progColor = $c['completed'] ? '#10b981' : 'var(--primary)';
        ?>
        <div class="mc-card wt-fade">
            <div class="mc-card-prog"><div class="mc-card-prog-fill" style="width:<?php echo $pct;?>%;background:<?php echo $progColor;?>"></div></div>
            <div class="mc-card-body">
                <div class="mc-ico-row">
                    <div class="mc-ico"><?php echo $icon;?></div>
                    <div style="flex:1;min-width:0">
                        <div class="mc-ctitle"><?php echo htmlspecialchars($c['title']);?></div>
                        <div class="mc-cmeta"><?php echo htmlspecialchars($c['subject']);?> · <?php echo htmlspecialchars($c['grade_level']??'');?></div>
                    </div>
                </div>
                <div class="mc-status-row">
                    <?php if($c['completed']):?>
                    <span class="badge-done">✓ Terminé</span>
                    <?php else:?>
                    <span class="badge-wip">⏳ En cours</span>
                    <?php endif;?>
                    <span class="mc-type"><?php echo $isAudio?'🎧':'🎬';?> <?php echo $pct;?>%</span>
                </div>
                <a href="../course.php?id=<?php echo $c['id'];?>" class="wt-btn wt-btn-primary" style="width:100%;justify-content:center;font-size:0.85rem">
                    <?php echo $c['completed']?'🔄 Revoir':'▶️ Continuer';?>
                </a>
            </div>
        </div>
        <?php endforeach;?>
    </div>
    <?php endif;?>
</div>
<?php include '../includes/footer.php';?>
