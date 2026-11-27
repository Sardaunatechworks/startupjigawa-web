-- Startup Jigawa Digital Innovation Center
-- Migration 002: Safe System Defaults (NO fabricated public claims or demo credentials)

INSERT IGNORE INTO `roles` (`name`, `description`) VALUES
  ('SUPER_ADMIN', 'Full system administration, user/role management, and all publishing rights'),
  ('ADMIN', 'Operational administration and full content publishing rights'),
  ('CONTENT_MANAGER', 'Manages pages, news, events, and general content'),
  ('PROGRAM_MANAGER', 'Manages programmes, opportunities, labs, and products'),
  ('RESEARCH_EDITOR', 'Manages research publications, impact metrics, and MEL evidence'),
  ('COMMUNICATIONS_OFFICER', 'Manages news, events, media, and enquiries'),
  ('REVIEWER', 'Reviews and approves/verifies submitted content before publication');

INSERT IGNORE INTO `permissions` (`name`, `description`) VALUES
  ('content.read', 'Read all draft/review/archived CMS content'),
  ('content.create', 'Create draft content items'),
  ('content.update', 'Edit existing content items'),
  ('content.review', 'Move content to review or verify accuracy'),
  ('content.approve', 'Approve and publish content publicly'),
  ('content.archive', 'Archive or delete content items'),
  ('programs.manage', 'Create and update programmes and opportunities'),
  ('impact.verify', 'Verify impact metrics and MEL evidence'),
  ('partners.manage', 'Manage partner records and visibility'),
  ('media.upload', 'Upload and manage media assets'),
  ('media.delete', 'Delete media assets'),
  ('inquiries.read', 'View contact submissions'),
  ('inquiries.manage', 'Update enquiry status and notes'),
  ('settings.manage', 'Update site settings and navigation'),
  ('users.manage', 'Create and manage staff users and roles'),
  ('audit.read', 'View system audit logs');

-- SUPER_ADMIN gets all permissions
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r CROSS JOIN `permissions` p WHERE r.name = 'SUPER_ADMIN';

-- ADMIN gets all except users.manage (or all operational)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p
WHERE r.name = 'ADMIN' AND p.name <> 'users.manage';

-- CONTENT_MANAGER
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p
WHERE r.name = 'CONTENT_MANAGER' AND p.name IN ('content.read','content.create','content.update','content.review','media.upload');

-- PROGRAM_MANAGER
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p
WHERE r.name = 'PROGRAM_MANAGER' AND p.name IN ('content.read','content.create','content.update','programs.manage','media.upload');

-- RESEARCH_EDITOR
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p
WHERE r.name = 'RESEARCH_EDITOR' AND p.name IN ('content.read','content.create','content.update','impact.verify','media.upload');

-- COMMUNICATIONS_OFFICER
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p
WHERE r.name = 'COMMUNICATIONS_OFFICER' AND p.name IN ('content.read','content.create','content.update','media.upload','inquiries.read','inquiries.manage');

-- REVIEWER
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p
WHERE r.name = 'REVIEWER' AND p.name IN ('content.read','content.review','content.approve','impact.verify','audit.read');

-- Safe institutional site settings grounded in Company Profile (RC 7256149)
INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`, `is_public`) VALUES
  ('organization', JSON_OBJECT(
    'orgName', 'Startup Jigawa Ltd',
    'rcNumber', 'RC 7256149',
    'email', 'info@startupjigawa.com',
    'phone', '+234 806 435 6660',
    'address', '97 Nasiriyya House, Along Nuhu Muhammad Sunusi Road, Dutse, Jigawa State, Nigeria',
    'operatingHours', 'Monday - Friday: 8:00 AM - 5:00 PM WAT',
    'applicationsEnabled', true,
    'maintenanceMode', false
  ), 1);

