-- Ejecutar en la base pos_core después de instalar el POS con el prefijo sx_pos_.
START TRANSACTION;

INSERT INTO sx_pos_role_has_permissions (permission_id, role_id)
SELECT permission.id, barber_role.id
FROM sx_pos_roles AS barber_role
CROSS JOIN sx_pos_permissions AS permission
WHERE barber_role.name = 'barbero' AND barber_role.guard_name = 'web' AND barber_role.company_id = 0
  AND permission.guard_name = 'web' AND permission.name IN ('open_cash_register', 'close_cash_register')
  AND NOT EXISTS (
      SELECT 1 FROM sx_pos_role_has_permissions AS assigned
      WHERE assigned.permission_id = permission.id AND assigned.role_id = barber_role.id
  );

COMMIT;
