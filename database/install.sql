SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS period_scores;
DROP TABLE IF EXISTS period_evaluator_weights;
DROP TABLE IF EXISTS period_category_weights;
DROP TABLE IF EXISTS response_items;
DROP TABLE IF EXISTS responses;
DROP TABLE IF EXISTS assignments;
DROP TABLE IF EXISTS questions;
DROP TABLE IF EXISTS periods;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(64) NOT NULL UNIQUE,
  full_name VARCHAR(128) NULL,

  -- نقش سیستمی (برای اینکه ادمین وجود داشته باشد، ولی در UI نمایش نمی‌دهیم)
  role ENUM('employee','admin') NOT NULL DEFAULT 'employee',

  -- سطح شغلی
  level ENUM('expert','manager') NOT NULL DEFAULT 'expert',

  -- مدیر مستقیم
  manager_id INT NULL,

  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,

  CONSTRAINT fk_users_manager FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE periods (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,

  -- سه وضعیت: پیش‌فرض، باز، بسته
  status ENUM('default','open','closed') NOT NULL DEFAULT 'default',

  created_at DATETIME NOT NULL,
  closed_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  period_id INT NOT NULL,
  category ENUM('behavior','competency','performance') NOT NULL,

  q_type ENUM('likert','descriptive') NOT NULL DEFAULT 'likert',
  text TEXT NOT NULL,

  -- امتیاز سوال فقط برای لیکرت
  points INT NOT NULL DEFAULT 0,

  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

  CONSTRAINT fk_questions_period FOREIGN KEY (period_id) REFERENCES periods(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  period_id INT NOT NULL,
  evaluator_id INT NOT NULL,
  evaluatee_id INT NOT NULL,

  relation_type ENUM('self','manager','peer','subordinate') NOT NULL,

  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_assign (period_id, evaluator_id, evaluatee_id, relation_type),

  CONSTRAINT fk_assign_period FOREIGN KEY (period_id) REFERENCES periods(id) ON DELETE CASCADE,
  CONSTRAINT fk_assign_eval FOREIGN KEY (evaluator_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_assign_ee FOREIGN KEY (evaluatee_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE responses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  period_id INT NOT NULL,
  assignment_id INT NOT NULL,
  status ENUM('draft','submitted') NOT NULL DEFAULT 'draft',
  comment TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  submitted_at DATETIME NULL,
  UNIQUE KEY uq_response (period_id, assignment_id),

  CONSTRAINT fk_resp_period FOREIGN KEY (period_id) REFERENCES periods(id) ON DELETE CASCADE,
  CONSTRAINT fk_resp_assignment FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE response_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  response_id INT NOT NULL,
  question_id INT NOT NULL,
  score TINYINT NULL,
  note VARCHAR(500) NULL,

  CONSTRAINT fk_ri_resp FOREIGN KEY (response_id) REFERENCES responses(id) ON DELETE CASCADE,
  CONSTRAINT fk_ri_q FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE period_category_weights (
  period_id INT NOT NULL,
  category ENUM('behavior','competency','performance') NOT NULL,
  weight DECIMAL(6,3) NOT NULL,
  PRIMARY KEY(period_id, category),
  CONSTRAINT fk_pcw_period FOREIGN KEY (period_id) REFERENCES periods(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE period_evaluator_weights (
  period_id INT NOT NULL,
  relation_type ENUM('self','manager','peer','subordinate') NOT NULL,
  weight DECIMAL(6,3) NOT NULL,
  PRIMARY KEY(period_id, relation_type),
  CONSTRAINT fk_pew_period FOREIGN KEY (period_id) REFERENCES periods(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE period_scores (
  period_id INT NOT NULL,
  user_id INT NOT NULL,
  final_score DECIMAL(6,3) NULL,
  behavior_score DECIMAL(6,3) NULL,
  competency_score DECIMAL(6,3) NULL,
  performance_score DECIMAL(6,3) NULL,
  gap_self_vs_others DECIMAL(6,3) NULL,
  computed_at DATETIME NOT NULL,
  PRIMARY KEY(period_id, user_id),

  CONSTRAINT fk_ps_period FOREIGN KEY (period_id) REFERENCES periods(id) ON DELETE CASCADE,
  CONSTRAINT fk_ps_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
