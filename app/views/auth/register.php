<?php
function e($v)
{
  return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}
function cls_invalid($errors, $field)
{
  return ($errors[$field] ?? '') !== '' ? 'is-invalid' : '';
}
var_dump(BASE_URL);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <title>Inscription</title>
  <link rel="stylesheet" href="/flight-mvc-validation-skeleton/public/css/bootstrap.min.css">
  <?php include __DIR__ . '/../partials/head-assets.php'; ?>
</head>

<body class="bg-light">

  <div class="row g-4 mb-5" style="margin-top: 150px; margin-left: 50px; margin-right: 50px;">

    <div class="col-lg-8">
      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-person-plus me-2 text-success"></i>
            User Registration with Password Strength
          </h5>
        </div>
        <div class="card-body">
          <?php if (!empty($success)): ?>
            <div class="alert alert-success">
              Connexion reussi ✅
            </div>
            <?php redirectWithDelay('/home', 2); ?>
          <?php endif; ?>
          <form @submit.prevent="submitForm()" method="post" action="/register">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Username</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-person"></i></span>
                  <input type="text" class="form-control <?= cls_invalid($errors, 'prenom') ?>" x-model="form.username"
                    @input="validateField('username')" :class="getFieldClass('username')" placeholder="Enter username"
                    required="" name="prenom">
                </div>
                <div class="invalid-feedback" x-show="errors.username" x-text="errors.username" style="display: none;">
                  <?= e($errors['prenom'] ?? '') ?>
                </div>
              </div>
              <div class="col-md-6">
                <label class="form-label">Email</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                  <input type="email" class="form-control <?= cls_invalid($errors, 'email') ?>" x-model="form.email"
                    @input="validateField('email')" :class="getFieldClass('email')" placeholder="Enter email"
                    required="" name="email">
                </div>
                <div class="invalid-feedback" x-show="errors.email" x-text="errors.email" style="display: none;">
                  <?= e($errors['email'] ?? '') ?>
                </div>
              </div>
              <div class="col-12">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" x-model="form.agreeTerms" required="" value="">
                  <label class="form-check-label">
                    I agree to the <a href="#" class="text-primary">Terms of Service</a> and <a href="#"
                      class="text-primary">Privacy Policy</a>
                  </label>
                </div>
              </div>
              <div class="col-12">
                <button type="submit" class="btn btn-success" :disabled="!isSubmittingReg">
                  <span v-if="isSubmittingReg">
                    <i class="bi bi-person-plus me-2"></i>
                  </span>

                  <span v-else>
                    <div class="spinner-border spinner-border-sm me-2"></div>
                    Creating Account...
                  </span>
                </button>

              </div>
            </div>
          </form>
        </div>
      </div>
    </div>

    <?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>

</html>