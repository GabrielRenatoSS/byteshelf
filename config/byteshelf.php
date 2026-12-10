<?php

return [
    // Utilizado somente pela migration inicial de transferência
    // do superadministrador para o banco de dados.
    'legacy_super_admin_id' => (int) env('SUPER_ADMIN_ID', 0),
];
