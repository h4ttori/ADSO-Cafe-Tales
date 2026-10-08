package com.cafesigev.dao;

import com.cafesigev.model.Resolucion;
import com.cafesigev.util.ConexionBD;
import java.sql.Connection;
import java.sql.Date;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.List;

/**
 * Resoluciones de facturación. {@code tomarSiguienteConsecutivo} y
 * {@code confirmarConsecutivo} se agregan con VTA: solo tienen sentido dentro
 * de la transacción de la venta.
 */
public class ResolucionDAO {

    private static final String SELECT_BASE =
            "SELECT r.id, r.numero, r.vendedor_id, u.nombre AS vendedor_nombre, r.prefijo, "
          + "       r.rango_desde, r.rango_hasta, r.consecutivo_actual, "
          + "       r.fecha_desde, r.fecha_hasta, r.estado "
          + "FROM resoluciones_facturacion r JOIN usuarios u ON u.id = r.vendedor_id ";

    /** Las activas primero, luego por vendedor y prefijo. */
    public List<Resolucion> listar() throws SQLException {
        List<Resolucion> resoluciones = new ArrayList<>();
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement(
                     SELECT_BASE + "ORDER BY (r.estado = 'activa') DESC, u.nombre, r.prefijo");
             ResultSet rs = ps.executeQuery()) {
            while (rs.next()) {
                resoluciones.add(mapear(rs));
            }
        }
        return resoluciones;
    }

    /** La activa y vigente hoy de ese vendedor, o {@code null}: en ese caso no puede vender. */
    public Resolucion buscarActiva(int vendedorId) throws SQLException {
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement(
                     SELECT_BASE + "WHERE r.vendedor_id = ? AND r.estado = 'activa' "
                   + "AND CURDATE() BETWEEN r.fecha_desde AND r.fecha_hasta ORDER BY r.id LIMIT 1")) {
            ps.setInt(1, vendedorId);
            try (ResultSet rs = ps.executeQuery()) {
                return rs.next() ? mapear(rs) : null;
            }
        }
    }

    /** El prefijo es único por vendedor: dos vendedores pueden repetirlo, uno solo no. */
    public boolean existePrefijo(int vendedorId, String prefijo) throws SQLException {
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement(
                     "SELECT 1 FROM resoluciones_facturacion WHERE vendedor_id = ? AND prefijo = ?")) {
            ps.setInt(1, vendedorId);
            ps.setString(2, prefijo);
            try (ResultSet rs = ps.executeQuery()) {
                return rs.next();
            }
        }
    }

    /** El número de la resolución DIAN sigue siendo único en todo el sistema. */
    public boolean existeNumero(String numero) throws SQLException {
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement(
                     "SELECT 1 FROM resoluciones_facturacion WHERE numero = ?")) {
            ps.setString(1, numero);
            try (ResultSet rs = ps.executeQuery()) {
                return rs.next();
            }
        }
    }

    /**
     * Alta de una resolución activa con {@code consecutivo_actual = rango_desde - 1}.
     * Lanza {@code SQLException} con código 1062 si el número o el prefijo ya existen.
     */
    public boolean registrar(Resolucion r) throws SQLException {
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement(
                     "INSERT INTO resoluciones_facturacion "
                   + "(numero, vendedor_id, prefijo, rango_desde, rango_hasta, consecutivo_actual, "
                   + " fecha_desde, fecha_hasta, estado) "
                   + "VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'activa')")) {
            ps.setString(1, r.getNumero());
            ps.setInt(2, r.getVendedorId());
            ps.setString(3, r.getPrefijo());
            ps.setInt(4, r.getRangoDesde());
            ps.setInt(5, r.getRangoHasta());
            ps.setInt(6, r.getRangoDesde() - 1);
            ps.setDate(7, Date.valueOf(r.getFechaDesde()));
            ps.setDate(8, Date.valueOf(r.getFechaHasta()));
            return ps.executeUpdate() == 1;
        }
    }

    /** No se borra: una resolución con facturas emitidas debe seguir existiendo. */
    public boolean desactivar(int id) throws SQLException {
        try (Connection conn = ConexionBD.obtenerConexion();
             PreparedStatement ps = conn.prepareStatement(
                     "UPDATE resoluciones_facturacion SET estado = 'inactiva' WHERE id = ?")) {
            ps.setInt(1, id);
            return ps.executeUpdate() == 1;
        }
    }

    private Resolucion mapear(ResultSet rs) throws SQLException {
        Resolucion r = new Resolucion();
        r.setId(rs.getInt("id"));
        r.setNumero(rs.getString("numero"));
        r.setVendedorId(rs.getInt("vendedor_id"));
        r.setVendedorNombre(rs.getString("vendedor_nombre"));
        r.setPrefijo(rs.getString("prefijo"));
        r.setRangoDesde(rs.getInt("rango_desde"));
        r.setRangoHasta(rs.getInt("rango_hasta"));
        r.setConsecutivoActual(rs.getInt("consecutivo_actual"));
        r.setFechaDesde(rs.getDate("fecha_desde").toLocalDate());
        r.setFechaHasta(rs.getDate("fecha_hasta").toLocalDate());
        r.setEstado(rs.getString("estado"));
        return r;
    }
}
