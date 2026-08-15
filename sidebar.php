<aside class="main-sidebar">
  <section class="sidebar">
    <div class="user-panel">
      <div class="pull-left image">
        <img src="dist/img/user2-160x160.jpg" class="img-circle" alt="User Image">
      </div>
      <div class="pull-left info">
        <p>Administrator</p>
        <a href="#"><i class="fa fa-circle text-success"></i> Online</a>
      </div>
    </div>

    <form action="#" method="get" class="sidebar-form">
      <div class="input-group">
        <input type="text" name="q" class="form-control" placeholder="Search...">
        <span class="input-group-btn">
          <button type="submit" name="search" id="search-btn" class="btn btn-flat"><i class="fa fa-search"></i></button>
        </span>
      </div>
    </form>
    <ul class="sidebar-menu" data-widget="tree">
      <li class="header">MAIN NAVIGATION</li>

      <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>">
        <a href="index.php">
          <i class="fa fa-dashboard"></i> <span>Dashboard</span>
        </a>
      </li>

      <li class="header">MAIN ENTITIES</li>

      <li class="<?php echo (strpos($_SERVER['PHP_SELF'], 'patients_') !== false) ? 'active' : ''; ?>">
        <a href="patients_manage.php">
          <i class="fa fa-users"></i> <span>Patients</span>
        </a>
      </li>

      <li class="<?php echo (strpos($_SERVER['PHP_SELF'], 'doctors_') !== false) ? 'active' : ''; ?>">
        <a href="doctors_manage.php">
          <i class="fa fa-user-md"></i> <span>Doctors</span>
        </a>
      </li>

      <li class="<?php echo (strpos($_SERVER['PHP_SELF'], 'appointments_') !== false) ? 'active' : ''; ?>">
        <a href="appointments_manage.php">
          <i class="fa fa-calendar"></i> <span>Appointments</span>
        </a>
      </li>

      <li class="<?php echo (strpos($_SERVER['PHP_SELF'], 'medical_records_') !== false) ? 'active' : ''; ?>">
        <a href="medical_records_manage.php">
          <i class="fa fa-file-text"></i> <span>Medical Records</span>
        </a>
      </li>

      <li class="<?php echo (strpos($_SERVER['PHP_SELF'], 'medicines_') !== false) ? 'active' : ''; ?>">
        <a href="medicines_manage.php">
          <i class="fa fa-medkit"></i> <span>Medicines</span>
        </a>
      </li>

      <li class="<?php echo (strpos($_SERVER['PHP_SELF'], 'prescriptions_') !== false) ? 'active' : ''; ?>">
        <a href="prescriptions_manage.php">
          <i class="fa fa-sticky-note"></i> <span>Prescriptions</span>
        </a>
      </li>

      <li class="<?php echo (strpos($_SERVER['PHP_SELF'], 'lab_tests_') !== false) ? 'active' : ''; ?>">
        <a href="lab_tests_manage.php">
          <i class="fa fa-flask"></i> <span>Lab Tests</span>
        </a>
      </li>

      <li class="<?php echo (strpos($_SERVER['PHP_SELF'], 'lab_reports_') !== false) ? 'active' : ''; ?>">
        <a href="lab_reports_manage.php">
          <i class="fa fa-file-text-o"></i> <span>Lab Reports</span>
        </a>
      </li>

      <li class="<?php echo (strpos($_SERVER['PHP_SELF'], 'billing_') !== false) ? 'active' : ''; ?>">
        <a href="billing_manage.php">
          <i class="fa fa-credit-card"></i> <span>Billing</span>
        </a>
      </li>

      <li>
        <a href="logout.php">
          <i class="fa fa-sign-out"></i> <span>Logout</span>
        </a>
      </li>
    </ul>
  </section>
</aside>