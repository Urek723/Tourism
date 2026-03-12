<!-- Navigation -->
<style>
  #mainNav {
    background-color: #333;
    font-size:18px;

  }
</style>
<nav class="navbar navbar-expand-lg navbar-dark fixed-top navbar-shrink" id="mainNav">
  <div class="container-fluid">
  <a class="navbar-brand" href="#page-top">
    <img src="<?php echo validate_image($_settings->info('logo')) ?>" style="width:60px; height:auto;" alt="Tupi Tourism Icon" class="navbar-icon me-2">
    <span class="text-warning">Tupi Tourism</span>
</a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarResponsive" aria-controls="navbarResponsive" aria-expanded="false" aria-label="Toggle navigation">
      Menu
      <i class="fas fa-bars ms-1"></i>
    </button>
    <div class="collapse navbar-collapse" id="navbarResponsive">
      <ul class="navbar-nav text-uppercase ms-auto py-4 py-lg-0">
        <li class="nav-item"><a class="nav-link" href="<?php echo $page != 'home' ? './' : ''  ?>">Home</a></li>
        <li class="nav-item">
          <a class="nav-link" href="./?page=packages" id="featured-link">Featured</a>
        </li>
        <li class="nav-item"><a class="nav-link" href="<?php echo $page != 'home' ? './' : ''  ?>#about">About</a></li>
        <li class="nav-item"><a class="nav-link" href="<?php echo $page != 'home' ? './' : ''  ?>#contact">Contact</a></li>
        <li class="nav-item"><a class="nav-link" href="./?page=policy">Travel Advisor</a></li>
        <li class="nav-item"><a class="nav-link" href="./?page=contacts">Helpline</a></li>

        <?php if (isset($_SESSION['userdata'])) : ?>
          <li class="nav-item"><a class="nav-link" href="./?page=edit_account"><i class="fa fa-user"></i> Hi, <?php echo $_settings->userdata('firstname'); ?>!</a></li>
          <li class="nav-item"><a class="nav-link" href="logout.php"><i class="fa fa-sign-out-alt"></i></a></li>
        <?php else : ?>
          <li class="nav-item"><a class="nav-link" href="javascript:void(0)" id="login_btn">Login</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<script>
  $(function() {

    var isLoggedIn = <?php echo isset($_SESSION['userdata']) ? 'true' : 'false'; ?>;


    $('#featured-link').click(function(e) {
      if (!isLoggedIn) {

        e.preventDefault();
        uni_modal("Login", "login.php", "large");
      } else {

        window.location.href = $(this).attr('href');
      }
    });

 
    $('#login_btn').click(function(e) {
      e.preventDefault();
      uni_modal("Login", "login.php", "large");
    });


    $('#navbarResponsive').on('show.bs.collapse', function() {
      $('#mainNav').addClass('navbar-shrink');
    });
    $('#navbarResponsive').on('hidden.bs.collapse', function() {
      if ($('body').offset.top == 0) {
        $('#mainNav').removeClass('navbar-shrink');
      }
    });
  });
</script>