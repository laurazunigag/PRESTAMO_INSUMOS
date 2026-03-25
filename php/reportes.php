    case 'usuarios_activos':
        $sql = "SELECT u.codigo_usuario, u.nombre, p.nombre_perfil
                FROM usuarios u
                INNER JOIN perfiles p ON u.id_perfil = p.id_perfil
                ORDER BY u.nombre";
        $resultado = $conexion->query($sql);
        $columnas = ['Código', 'Nombre', 'Perfil'];
        echo generarTablaHTML($resultado, $columnas);
        break; 