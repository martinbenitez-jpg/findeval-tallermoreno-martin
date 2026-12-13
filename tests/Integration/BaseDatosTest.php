<?php
use PHPUnit\Framework\TestCase;

/**
 * Pruebas de integracion contra la base de datos real (MariaDB del despliegue),
 * conectando con el MISMO usuario de minimos privilegios que usa la aplicacion.
 * Se omiten si no hay variables de entorno de conexion (p. ej. en un equipo sin BD).
 * Las escrituras se hacen dentro de una transaccion que se revierte.
 */
final class BaseDatosTest extends TestCase
{
    private static ?mysqli $db = null;
    private static string $nombreBd = '';

    public static function setUpBeforeClass(): void
    {
        $host = getenv('DB_HOST');
        $user = getenv('MARIADB_USER');
        $pass = getenv('MARIADB_PASSWORD');
        self::$nombreBd = (string) getenv('MARIADB_DATABASE');
        if (!$host || !$user || !$pass || self::$nombreBd === '') {
            self::markTestSkipped('Sin variables de conexion a la BD: pruebas de integracion omitidas.');
        }
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        self::$db = new mysqli($host, $user, $pass, self::$nombreBd);
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$db) {
            self::$db->close();
        }
    }

    private function codigoDeError(callable $f): ?int
    {
        try {
            $f();
        } catch (mysqli_sql_exception $e) {
            return $e->getCode();
        }
        return null;
    }

    public function testConectaConElUsuarioDeLaAplicacion(): void
    {
        $fila = self::$db->query('SELECT DATABASE()')->fetch_row();
        $this->assertSame(self::$nombreBd, $fila[0]);
    }

    public function testExistenLasTablasDelNegocio(): void
    {
        $tablas = array_column(self::$db->query('SHOW TABLES')->fetch_all(), 0);
        foreach (['citas', 'clientes', 'personal'] as $t) {
            $this->assertContains($t, $tablas, "Falta la tabla $t");
        }
    }

    public function testCitasTieneLasColumnasQueUsaElPanel(): void
    {
        $cols = array_column(self::$db->query('SHOW COLUMNS FROM citas')->fetch_all(), 0);
        foreach (['id', 'estado', 'observaciones'] as $c) {
            $this->assertContains($c, $cols, "Falta la columna citas.$c");
        }
    }

    public function testSePuedeActualizarObservacionesYRevertir(): void
    {
        $fila = self::$db->query('SELECT observaciones FROM citas WHERE id = 1')->fetch_row();
        if ($fila === null) {
            $this->markTestSkipped('No existe la cita 1 en esta BD.');
        }
        self::$db->begin_transaction();
        try {
            self::$db->query("UPDATE citas SET observaciones = CONCAT(IFNULL(observaciones, ''), ' ZZ-PHPUNIT') WHERE id = 1");
            $nueva = self::$db->query('SELECT observaciones FROM citas WHERE id = 1')->fetch_row()[0];
            $this->assertStringEndsWith(' ZZ-PHPUNIT', $nueva);
        } finally {
            self::$db->rollback();
        }
    }

    public function testElUsuarioNoPuedeCrearTablas(): void
    {
        $codigo = $this->codigoDeError(function () {
            self::$db->query('CREATE TABLE zz_phpunit (i INT)');
        });
        if ($codigo === null) {
            self::$db->query('DROP TABLE IF EXISTS zz_phpunit');
            $this->fail('El usuario de la aplicacion pudo crear una tabla: tiene demasiados privilegios.');
        }
        $this->assertSame(1142, $codigo);
    }

    public function testElUsuarioNoPuedeLeerElCatalogoDeUsuarios(): void
    {
        $codigo = $this->codigoDeError(function () {
            self::$db->query('SELECT user FROM mysql.user');
        });
        $this->assertContains($codigo, [1142, 1044], 'El usuario puede leer mysql.user.');
    }

    public function testElUsuarioNoPuedeUsarOtraBaseDeDatos(): void
    {
        $codigo = $this->codigoDeError(function () {
            self::$db->query('USE mysql');
        });
        $this->assertSame(1044, $codigo);
    }

    public function testElUsuarioNoPuedeLeerFicherosDelServidor(): void
    {
        $fila = self::$db->query("SELECT LOAD_FILE('/etc/passwd')")->fetch_row();
        $this->assertNull($fila[0], 'LOAD_FILE devolvio contenido: el usuario tiene el privilegio FILE.');
    }

    public function testLosPrivilegiosSonSoloLosNecesarios(): void
    {
        $texto = '';
        foreach (self::$db->query('SHOW GRANTS FOR CURRENT_USER()')->fetch_all() as $f) {
            $texto .= $f[0] . "\n";
        }
        foreach (['SELECT', 'INSERT', 'UPDATE', 'DELETE'] as $p) {
            $this->assertTrue(str_contains($texto, $p), "Falta el privilegio $p.");
        }
        $this->assertFalse(str_contains($texto, 'ALL PRIVILEGES'), 'Tiene ALL PRIVILEGES.');
        $this->assertFalse(str_contains($texto, 'GRANT OPTION'), 'Tiene GRANT OPTION.');
    }
}
