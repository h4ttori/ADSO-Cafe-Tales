package com.cafesigev.dao;

import com.cafesigev.model.Rol;
import com.cafesigev.model.Usuario;
import com.cafesigev.util.ConexionBD;
import com.cafesigev.util.PasswordUtil;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.List;

public class UsuarioDAO {

    /** Código de error de MySQL para clave duplicada (ER_DUP_ENTRY). */
    public static final int MYSQL_DUPLICADO = 1062;

    private static final String SELECT_BASE =
            "SELECT u.id, u.nombre, u.email, u.password_hash, u.insignia_barista, u.estado, "
          + "       r.id AS rol_id, r.nombre AS rol_nombre "
          + "FROM usuarios u JOIN roles r ON r.id = u.rol_id ";

    /** Hash válido de una contraseña cualquiera: iguala el tiempo de respuesta cuando el correo no existe. */
    private static final String HASH_SENUELO = PasswordUtil.hashear("señuelo-sin-uso");

    /**
     * Devuelve el usuario (sin su hash) si el correo y la contraseña son
     * correctos, esté activo o no: quien llama debe revisar {@code isActivo()}.
     * {@code null} si el correo no existe o la contraseña no coincide, sin
     * distinguir cuál.
     */
    public Usuario autenticar(String email, String passwordPlano) throws SQLException {
        Usuario u = buscarPorEmail(email);
        boolean correcta = PasswordUtil.verificar(passwordPlano, u != null ? u.getPasswordHash() : HASH_SENUELO);
        if (u == null || !correcta) {
            return null;
        }
        u.setPasswordHash(null);
        return u;
    }

    /** Filtros opcionales: {@code rolId} nulo y {@code estado} nulo o vacío significan "todos". */
    public List<Usuario> listar(Integer rolId, String estado) throws SQLException {
        StringBuilder sql = new StringBuilder(SELECT_BASE).append("WHERE 1 = 1 ");
        List<Object> parametros = new ArrayList<>();
        if (rolId != null) {
            sql.append("AND u.rol_id = ? ");
            parametros.add(rolId);
        }
        if (estado != null && !estado.isEmpty()) {
            sql.append("AND u.estado = ? ");
            parametros.add(estado);
        }
        sql.append("ORDER BY u.nombre");

        List<Usuario> usuarios = new ArrayList<>();
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement(sql.toString())) {
            for (int i = 0; i < parametros.size(); i++) {
                ps.setObject(i + 1, parametros.get(i));
            }
            try (ResultSet rs = ps.executeQuery()) {
                while (rs.next()) {
                    Usuario u = mapear(rs);
                    u.setPasswordHash(null);
                    usuarios.add(u);
                }
            }
        }
        return usuarios;
    }

    /**
     * Usuarios activos cuyo rol puede registrar ventas ({@code VTA_REGISTRAR}): los que
     * facturan. Se decide por permiso, no por el nombre del rol.
     */
    public List<Usuario> listarVendedores() throws SQLException {
        String sql = SELECT_BASE
                + "WHERE u.estado = 'activo' AND EXISTS ("
                + "  SELECT 1 FROM rol_permisos rp JOIN permisos p ON p.id = rp.permiso_id "
                + "   WHERE rp.rol_id = u.rol_id AND p.codigo = 'VTA_REGISTRAR') "
                + "ORDER BY u.nombre";
        List<Usuario> vendedores = new ArrayList<>();
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                Usuario u = mapear(rs);
                u.setPasswordHash(null);
                vendedores.add(u);
            }
        }
        return vendedores;
    }

    /** Solo activos. */
    public List<Usuario> listar() throws SQLException {
        return listar(null, "activo");
    }

    /** Sin el hash: es lo que se puede mostrar. */
    public Usuario buscarPorId(int id) throws SQLException {
        Usuario u = uno(SELECT_BASE + "WHERE u.id = ?", id);
        if (u != null) {
            u.setPasswordHash(null);
        }
        return u;
    }

    /** Incluye el hash: solo para autenticar. Sirve también para validar unicidad. */
    public Usuario buscarPorEmail(String email) throws SQLException {
        return uno(SELECT_BASE + "WHERE u.email = ?", email);
    }

    /** Hashea la contraseña antes de insertar. Lanza SQLException con código 1062 si el correo ya existe. */
    public boolean guardar(Usuario usuario, String passwordPlano) throws SQLException {
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement(
                     "INSERT INTO usuarios (nombre, email, password_hash, rol_id) VALUES (?, ?, ?, ?)")) {
            ps.setString(1, usuario.getNombre());
            ps.setString(2, usuario.getEmail());
            ps.setString(3, PasswordUtil.hashear(passwordPlano));
            ps.setInt(4, usuario.getRol().getId());
            return ps.executeUpdate() == 1;
        }
    }

    /** No toca la contraseña ni la insignia (RN-USR-006). */
    public boolean actualizar(Usuario usuario) throws SQLException {
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement(
                     "UPDATE usuarios SET nombre = ?, email = ?, rol_id = ? WHERE id = ?")) {
            ps.setString(1, usuario.getNombre());
            ps.setString(2, usuario.getEmail());
            ps.setInt(3, usuario.getRol().getId());
            ps.setInt(4, usuario.getId());
            return ps.executeUpdate() == 1;
        }
    }

    public boolean desactivar(int id) throws SQLException {
        return cambiarEstado(id, "inactivo");
    }

    public boolean activar(int id) throws SQLException {
        return cambiarEstado(id, "activo");
    }

    private boolean cambiarEstado(int id, String estado) throws SQLException {
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement("UPDATE usuarios SET estado = ? WHERE id = ?")) {
            ps.setString(1, estado);
            ps.setInt(2, id);
            return ps.executeUpdate() == 1;
        }
    }

    private Usuario uno(String sql, Object parametro) throws SQLException {
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement(sql)) {
            ps.setObject(1, parametro);
            try (ResultSet rs = ps.executeQuery()) {
                return rs.next() ? mapear(rs) : null;
            }
        }
    }

    private Usuario mapear(ResultSet rs) throws SQLException {
        Usuario u = new Usuario();
        u.setId(rs.getInt("id"));
        u.setNombre(rs.getString("nombre"));
        u.setEmail(rs.getString("email"));
        u.setPasswordHash(rs.getString("password_hash"));
        u.setInsigniaBarista(rs.getBoolean("insignia_barista"));
        u.setEstado(rs.getString("estado"));
        u.setRol(new Rol(rs.getInt("rol_id"), rs.getString("rol_nombre")));
        return u;
    }
}
