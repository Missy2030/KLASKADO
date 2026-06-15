<?php
require_once __DIR__ . '/../private/db_connection.php';
if (!isset($_SESSION['user_id'])||!in_array($_SESSION['user_role'],['teacher','admin'])){header('Location: ../login.php');exit();}
$tid=$_SESSION['user_id'];
try{
    $stmt=$pdo->prepare("SELECT COUNT(*) FROM courses WHERE teacher_id=? AND is_active=1"); $stmt->execute([$tid]); $nCourses=$stmt->fetchColumn();
    $stmt=$pdo->prepare("SELECT COUNT(DISTINCT up.user_id) FROM user_progress up JOIN courses c ON up.course_id=c.id WHERE c.teacher_id=?"); $stmt->execute([$tid]); $nStudents=$stmt->fetchColumn();
    $stmt=$pdo->prepare("SELECT ROUND(AVG(up.quiz_score),1) FROM user_progress up JOIN courses c ON up.course_id=c.id WHERE c.teacher_id=? AND up.quiz_score IS NOT NULL"); $stmt->execute([$tid]); $avgScore=$stmt->fetchColumn();
    $stmt=$pdo->prepare("SELECT c.*,COUNT(DISTINCT up.user_id) as enrolled FROM courses c LEFT JOIN user_progress up ON c.id=up.course_id WHERE c.teacher_id=? GROUP BY c.id ORDER BY c.created_at DESC LIMIT 6"); $stmt->execute([$tid]); $courses=$stmt->fetchAll();
    $stmt=$pdo->prepare("SELECT u.first_name,u.last_name,u.grade,MAX(up.updated_at) as last_active,ROUND(AVG(up.quiz_score),1) as avg FROM users u JOIN user_progress up ON u.id=up.user_id JOIN courses c ON up.course_id=c.id WHERE c.teacher_id=? GROUP BY u.id ORDER BY last_active DESC LIMIT 8"); $stmt->execute([$tid]); $students=$stmt->fetchAll();
}catch(Exception $e){$nCourses=0;$nStudents=0;$avgScore=0;$courses=[];$students=[];}

$page_title='Espace enseignant — Klaskado'; $active_page='teacher'; $depth='../';
include '/includes/navbar.php';
?>
<style>
.th{background:var(--g-teacher,linear-gradient(135deg,#065F46,#059669));padding:44px 28px;color:white;position:relative;overflow:hidden}
.th::before{content:'';position:absolute;top:-60px;right:-60px;width:280px;height:280px;border-radius:50%;background:rgba(255,255,255,0.07)}
.th-in{max-width:1300px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:20px;position:relative;z-index:1}
.th h1{color:white;font-size:1.9rem;margin-bottom:6px} .th p{color:rgba(255,255,255,0.75)}
[data-theme="dark"] .th{background:linear-gradient(135deg,#023d2b,#036b4a)}
</style>
<div class="th"><div class="th-in">
    <div class="wt-fade"><h1>👨‍🏫 Bonjour, <?php echo htmlspecialchars(explode(' ',$_SESSION['user_name'])[0]);?> !</h1><p>Gérez vos cours et suivez vos élèves</p></div>
    <div style="display:flex;gap:10px;flex-wrap:wrap" class="wt-fade-1">
        <a href="upload_course.php" class="wt-btn" style="background:rgba(255,255,255,0.2);color:white;border:1.5px solid rgba(255,255,255,0.35)"><i class="fas fa-plus"></i> Nouveau cours</a>
        <a href="create_quiz.php"   class="wt-btn" style="background:rgba(255,255,255,0.12);color:white;border:1.5px solid rgba(255,255,255,0.25)"><i class="fas fa-question-circle"></i> Créer un quiz</a>
    </div>
</div></div>

<div class="wt-main">
<div class="wt-grid-3 wt-fade" style="margin-bottom:28px">
    <?php foreach([
        ['fas fa-video','var(--g-teacher)',$nCourses,'Mes cours actifs','var(--g-teacher)'],
        ['fas fa-users','var(--g-primary)',$nStudents,'Élèves inscrits','var(--g-primary)'],
        ['fas fa-star','var(--g-accent)',$avgScore?$avgScore.'/10':'—','Score moyen','var(--g-accent)'],
    ] as $s):?>
    <div class="wt-stat-card" style="--stat-accent:<?php echo $s[4];?>">
        <div class="wt-stat-icon" style="background:<?php echo $s[1];?>"><i class="<?php echo $s[0];?>"></i></div>
        <div><div class="wt-stat-value"><?php echo $s[2];?></div><div class="wt-stat-label"><?php echo $s[3];?></div></div>
    </div>
    <?php endforeach;?>
</div>

<div class="wt-grid-2" style="align-items:start">
<div class="wt-card wt-fade">
    <div class="wt-card-header"><span class="wt-card-title"><i class="fas fa-video" style="color:var(--green)"></i> Mes cours</span><a href="upload_course.php" class="wt-btn wt-btn-green wt-btn-sm"><i class="fas fa-plus"></i> Ajouter</a></div>
    <div class="wt-card-body" style="padding:0">
    <?php if(empty($courses)):?>
    <div class="wt-empty"><div class="wt-empty-icon">🎬</div><h3>Aucun cours publié</h3><p>Ajoutez votre premier cours !</p></div>
    <?php else: foreach($courses as $c):?>
    <div style="display:flex;align-items:center;gap:14px;padding:14px 20px;border-bottom:1px solid var(--border);transition:background var(--t)" onmouseover="this.style.background='var(--primary-bg)'" onmouseout="this.style.background=''">
        <div style="width:44px;height:44px;border-radius:var(--r);background:var(--primary-bg);display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0">📹</div>
        <div style="flex:1;min-width:0"><div style="font-size:0.9rem;font-weight:800;color:var(--txt);margin-bottom:3px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?php echo htmlspecialchars($c['title']);?></div><div style="font-size:0.75rem;color:var(--txt4)"><?php echo htmlspecialchars(ucfirst($c['subject']??''));?> · <?php echo $c['enrolled'];?> élève(s)</div></div>
        <span class="wt-badge <?php echo $c['is_active']?'wt-badge-green':'wt-badge-gray';?>"><?php echo $c['is_active']?'Actif':'Inactif';?></span>
    </div>
    <?php endforeach;endif;?>
    </div>
</div>

<div class="wt-card wt-fade-1">
    <div class="wt-card-header"><span class="wt-card-title"><i class="fas fa-users" style="color:var(--primary)"></i> Mes élèves récents</span><a href="my_students.php" class="wt-btn wt-btn-ghost wt-btn-sm">Voir tout</a></div>
    <div class="wt-card-body" style="padding:0">
    <?php if(empty($students)):?>
    <div class="wt-empty"><div class="wt-empty-icon">👥</div><h3>Aucun élève encore</h3></div>
    <?php else: foreach($students as $s):
        $score=$s['avg']??0; $sc=$score>=7?'wt-badge-green':($score>=5?'wt-badge-gold':'wt-badge-red');
    ?>
    <div style="display:flex;align-items:center;gap:12px;padding:12px 20px;border-bottom:1px solid var(--border)">
        <div style="width:38px;height:38px;border-radius:50%;background:var(--g-primary);color:white;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:0.9rem;flex-shrink:0"><?php echo strtoupper(substr($s['first_name'],0,1));?></div>
        <div style="flex:1"><div style="font-size:0.875rem;font-weight:800;color:var(--txt)"><?php echo htmlspecialchars($s['first_name'].' '.$s['last_name']);?></div><div style="font-size:0.75rem;color:var(--txt4)"><?php echo htmlspecialchars($s['grade']??'');?></div></div>
        <span class="wt-badge <?php echo $sc;?>"><?php echo $score?$score.'/10':'—';?></span>
    </div>
    <?php endforeach;endif;?>
    </div>
</div>
</div>
</div>
<?php include '../includes/footer.php';?>