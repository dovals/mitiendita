<?php
include 'includes/header.php';

// Si ya hay sesión activa, redirige al dashboard
if (isset($_SESSION['vendedor_id'])) {
    header("Location: dashboard.php");
    exit;
}
?>

<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card shadow-lg" id="loginCard">
      <div class="card-body">
        <h3 class="text-center mb-4">Iniciar Sesión</h3>
        <div id="alerta"></div>
        <form id="loginForm">
          <div class="mb-3">
            <label for="email" class="form-label">Correo electrónico</label>
            <input type="email" class="form-control" id="email" name="email" required>
          </div>
          <div class="mb-3 position-relative">
            <label for="password" class="form-label">Contraseña</label>
            <input type="password" class="form-control" id="password" name="password" required>
            <span id="togglePassword" style="position:absolute; right:15px; top:38px; cursor:pointer; color:#6c757d;">👁️</span>
          </div>
          <button type="submit" class="btn btn-primary w-100">Ingresar</button>
        </form>
        <div class="text-center mt-3">
          <p>¿No tienes cuenta? <a href="register.php">Regístrate aquí</a></p>
        </div>
      </div>
    </div>
  </div>
</div>

<style>
/* Animación shake */
@keyframes shake {
  0% { transform: translateX(0); }
  20% { transform: translateX(-8px); }
  40% { transform: translateX(8px); }
  60% { transform: translateX(-8px); }
  80% { transform: translateX(8px); }
  100% { transform: translateX(0); }
}
.shake {
  animation: shake 0.4s;
}
</style>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
// Mostrar/ocultar contraseña
$("#togglePassword").click(function(){
    let passInput = $("#password");
    passInput.attr("type", passInput.attr("type") === "password" ? "text" : "password");
});

// Login con AJAX
$("#loginForm").submit(function(e){
    e.preventDefault();
    let email = $("#email").val();
    let password = $("#password").val();

    $.post("procesar_login.php", {email: email, password: password}, function(resp){
        if(resp.success){
            window.location.href = "dashboard.php";
        } else {
            $("#alerta").html(`<div class="alert alert-danger">${resp.error}</div>`);
            $("#email").val(email); // Mantener correo
            // Agregar efecto shake
            let card = $("#loginCard");
            card.addClass("shake");
            setTimeout(()=>card.removeClass("shake"), 400);
        }
    }, "json");
});
</script>
