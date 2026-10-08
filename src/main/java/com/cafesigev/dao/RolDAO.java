package com.cafesigev.dao;

import com.cafesigev.model.Rol;
import com.cafesigev.util.ConexionBD;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.List;

public class RolDAO {

    public List<Rol> listar() throws SQLException {
        List<Rol> roles = new ArrayList<>();
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement("SELECT id, nombre FROM roles ORDER BY id");
             ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                roles.add(new Rol(rs.getInt("id"), rs.getString("nombre")));
            }
        }
        return roles;
    }

    public Rol buscarPorId(int id) throws SQLException {
        return uno("SELECT id, nombre FROM roles WHERE id = ?", id);
    }

    /** Lo usa el auto-registro para asignar el rol Cliente en el servidor. */
    public Rol buscarPorNombre(String nombre) throws SQLException {
        return uno("SELECT id, nombre FROM roles WHERE nombre = ?", nombre);
    }

    private Rol uno(String sql, Object parametro) throws SQLException {
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement(sql)) {
            ps.setObject(1, parametro);
            try (ResultSet rs = ps.executeQuery()) {
                return rs.next() ? new Rol(rs.getInt("id"), rs.getString("nombre")) : null;
            }
        }
    }
}
