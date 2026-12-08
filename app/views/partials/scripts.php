<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <script type="module" crossorigin src="/assets/vendor-bootstrap-C9iorZI5.js"></script>
    <script type="module" crossorigin src="/assets/vendor-charts-DGwYAWel.js"></script>
    <script type="module" crossorigin src="/assets/vendor-ui-CflGdlft.js"></script>
    <script type="module" crossorigin src="/assets/main-DwHigVru.js"></script>
    <script type="module" crossorigin src="/assets/forms-CC-rf4V3.js"></script>
    <script type="module" crossorigin src="/assets/messages-ByX9g5H4.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
        const toggleButton = document.querySelector('[data-sidebar-toggle]');
        const wrapper = document.getElementById('admin-wrapper');

        if (toggleButton && wrapper) {
          // Set initial state from localStorage
          const isCollapsed = localStorage.getItem('sidebar-collapsed') === 'true';
          if (isCollapsed) {
            wrapper.classList.add('sidebar-collapsed');
            toggleButton.classList.add('is-active');
          }

          // Attach click listener
          toggleButton.addEventListener('click', () => {
            const isCurrentlyCollapsed = wrapper.classList.contains('sidebar-collapsed');
            
            if (isCurrentlyCollapsed) {
              wrapper.classList.remove('sidebar-collapsed');
              toggleButton.classList.remove('is-active');
              localStorage.setItem('sidebar-collapsed', 'false');
            } else {
              wrapper.classList.add('sidebar-collapsed');
              toggleButton.classList.add('is-active');
              localStorage.setItem('sidebar-collapsed', 'true');
            }
          });
        }
      });

      document.getElementById('logout').addEventListener('click',(e) => {
        e.preventDefault();

        fetch('/logout', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.redirect) {
                window.location.href = data.redirect;
            }
        })
        .catch(err => console.error('Logout error:', err));
    };)

   data() {
  return {
    isSubmittingReg: false,
    errors: {},
    form: {
      prenom: '',
      email: ''
    }
  }
}

 async submitForm() {
    this.isSubmittingReg = true;

      await new Promise((e) => setTimeout(e, 1500));

      this.isSubmittingReg = false;
      alert("Registration form submitted!");

    try {
      const response = await fetch('/api/validate/register', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          prenom: this.form.prenom,
          email: this.form.email
        })
      })

      const data = await response.json()

      if (!data.ok) {
        // erreurs de validation PHP
        this.errors = data.errors
        return
      }

      // ✅ succès
      console.log('Validation OK', data.values)
      alert('Inscription validée !')

    } catch (e) {
      console.error(e)
      this.errors = { _global: 'Erreur réseau.' }
    } finally {
      this.isSubmittingReg = false
    }
  }
    </script>

</body>
</html>

