<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tablas de los bounded contexts Curso (cur_cursos) e Inscripcion (ins_inscripciones), sin clave foránea entre ellas';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE cur_cursos (id CHAR(36) NOT NULL, titulo VARCHAR(255) NOT NULL, fecha_inicio DATE NOT NULL, plazas_maximas INT NOT NULL, plazas_ocupadas INT NOT NULL, estado VARCHAR(20) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE ins_inscripciones (id CHAR(36) NOT NULL, alumno_id CHAR(36) NOT NULL, curso_id CHAR(36) NOT NULL, estado VARCHAR(20) NOT NULL, INDEX idx_ins_alumno (alumno_id), INDEX idx_ins_curso_estado (curso_id, estado), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE ins_inscripciones');
        $this->addSql('DROP TABLE cur_cursos');
    }
}
