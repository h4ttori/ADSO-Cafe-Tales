package com.cafesigev.dao;

import com.cafesigev.model.Permiso;
import com.cafesigev.util.ConexionBD;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.Collections;
import java.util.LinkedHashMap;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Map;
import java.util.Set;

public class PermisoDAO {

    /** Permiso sin el cual nadie podría volver a administrar la matriz (RN-USR-007). */
    public static final String PERMISO_ADMINISTRAR_ROLES = "ROL_ADMINISTRAR";

    private static final String SQL_CODIGOS_DE_ROL =
            "SELECT p.codigo FROM rol_permisos rp "
          + "JOIN permisos p ON p.id = rp.permiso_id "
          + "WHERE rp.rol_id = ?";

    /** Se llama una sola vez, al iniciar sesión: el resultado vive en la sesión. */
    public Set<String> codigosDeRol(int rolId) throws SQLException {
        Set<String> codigos = new LinkedHashSet<>();
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement(SQL_CODIGOS_DE_ROL)) {
            ps.setInt(1, rolId);
            try (ResultSet rs = ps.executeQuery()) {
                while (rs.next()) {
                    codigos.add(rs.getString(1));
                }
            }
        }
        return Collections.unmodifiableSet(codigos);
    }

    /** Catálogo completo ordenado por módulo y código. */
    public List<Permiso> listarTodos() throws SQLException {
        List<Permiso> permisos = new ArrayList<>();
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement(
                     "SELECT id, codigo, modulo, descripcion FROM permisos ORDER BY modulo, codigo");
             ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                permisos.add(new Permiso(rs.getInt("id"), rs.getString("codigo"),
                        rs.getString("modulo"), rs.getString("descripcion")));
            }
        }
        return permisos;
    }

    /** Permisos agrupados por módulo, para pintar la matriz por bloques. */
    public Map<String, List<Permiso>> listarPorModulo() throws SQLException {
        Map<String, List<Permiso>> porModulo = new LinkedHashMap<>();
        for (Permiso p : listarTodos()) {
            porModulo.computeIfAbsent(p.getModulo(), k -> new ArrayList<>()).add(p);
        }
        return porModulo;
    }

    /** Ids de los permisos asignados a un rol (para marcar las casillas). */
    public Set<Integer> idsDeRol(int rolId) throws SQLException {
        Set<Integer> ids = new LinkedHashSet<>();
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement(
                     "SELECT permiso_id FROM rol_permisos WHERE rol_id = ?")) {
            ps.setInt(1, rolId);
            try (ResultSet rs = ps.executeQuery()) {
                while (rs.next()) {
                    ids.add(rs.getInt(1));
                }
            }
        }
        return ids;
    }

    /**
     * Transaccional: borra las asignaciones del rol e inserta las nuevas.
     *
     * @return {@code false} (sin cambios) si el resultado dejaría al sistema sin ningún rol con
     *         {@code ROL_ADMINISTRAR}; RN-USR-007.
     * @throws SQLException si algún id de permiso no existe o falla la base
     */
    public boolean reemplazarPermisosDeRol(int rolId, List<Integer> idsPermiso) throws SQLException {
        try (Connection conn = ConexionBD.obtenerConexion()) {
            boolean confirmada = false;
            try {
                conn.setAutoCommit(false);

                try (PreparedStatement borrar = conn.prepareStatement(
                        "DELETE FROM rol_permisos WHERE rol_id = ?")) {
                    borrar.setInt(1, rolId);
                    borrar.executeUpdate();
                }
                try (PreparedStatement insertar = conn.prepareStatement(
                        "INSERT INTO rol_permisos (rol_id, permiso_id) VALUES (?, ?)")) {
                    for (int permisoId : idsPermiso) {
                        insertar.setInt(1, rolId);
                        insertar.setInt(2, permisoId);
                        insertar.addBatch();
                    }
                    insertar.executeBatch();
                }

                if (!quedaAlguienConPermisoDeAdministrar(conn)) {
                    conn.rollback();
                    return false;
                }
                conn.commit();
                confirmada = true;
                return true;
            } finally {
                if (!confirmada) {
                    conn.rollback();
                }
                conn.setAutoCommit(true);   // con pool, close() devuelve la conexión: no puede volver en false
            }
        }
    }

    private boolean quedaAlguienConPermisoDeAdministrar(Connection conn) throws SQLException {
        try (PreparedStatement ps = conn.prepareStatement(
                "SELECT COUNT(*) FROM rol_permisos rp JOIN permisos p ON p.id = rp.permiso_id "
              + "WHERE p.codigo = ?")) {
            ps.setString(1, PERMISO_ADMINISTRAR_ROLES);
            try (ResultSet rs = ps.executeQuery()) {
                return rs.next() && rs.getInt(1) > 0;
            }
        }
    }
}
