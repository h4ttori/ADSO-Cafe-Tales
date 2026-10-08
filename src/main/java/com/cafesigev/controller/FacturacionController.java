package com.cafesigev.controller;

import com.cafesigev.dao.ResolucionDAO;
import com.cafesigev.dao.UsuarioDAO;
import com.cafesigev.model.Resolucion;
import com.cafesigev.model.Usuario;
import com.cafesigev.util.Autorizacion;
import com.cafesigev.util.ResolucionValidador;
import jakarta.servlet.ServletException;
import jakarta.servlet.annotation.WebServlet;
import jakarta.servlet.http.HttpServlet;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import java.io.IOException;
import java.sql.SQLException;
import java.time.LocalDate;
import java.time.format.DateTimeParseException;
import java.util.HashSet;
import java.util.List;
import java.util.Map;
import java.util.Set;
import java.util.logging.Level;
import java.util.logging.Logger;

/**
 * Resoluciones de facturación. Solo con {@code RES_ADMINISTRAR}. Los datos del
 * emisor ({@code /facturacion/empresa}) se agregan con VTA, que es quien los imprime.
 */
@WebServlet(urlPatterns = {"/facturacion/resoluciones", "/facturacion/resoluciones/nueva",
                           "/facturacion/resoluciones/desactivar"})
public class FacturacionController extends HttpServlet {

    private static final Logger LOG = Logger.getLogger(FacturacionController.class.getName());
    private static final String PERMISO = "RES_ADMINISTRAR";
    private static final String VISTA = "/WEB-INF/views/facturacion/resoluciones.jsp";

    private final ResolucionDAO resolucionDAO = new ResolucionDAO();
    private final UsuarioDAO usuarioDAO = new UsuarioDAO();

    @Override
    protected void doGet(HttpServletRequest request, HttpServletResponse response)
            throws ServletException, IOException {
        if (!Autorizacion.tienePermiso(request, PERMISO)) {
            response.sendError(HttpServletResponse.SC_FORBIDDEN);
            return;
        }
        if (!"/facturacion/resoluciones".equals(request.getServletPath())) {
            response.sendError(HttpServletResponse.SC_METHOD_NOT_ALLOWED);
            return;
        }
        try {
            mostrar(request, response, new Resolucion(), Map.of());
        } catch (SQLException e) {
            error(response, e);
        }
    }

    @Override
    protected void doPost(HttpServletRequest request, HttpServletResponse response)
            throws ServletException, IOException {
        if (!Autorizacion.tienePermiso(request, PERMISO)) {
            response.sendError(HttpServletResponse.SC_FORBIDDEN);
            return;
        }
        try {
            switch (request.getServletPath()) {
                case "/facturacion/resoluciones/nueva" -> registrar(request, response);
                case "/facturacion/resoluciones/desactivar" -> desactivar(request, response);
                default -> response.sendError(HttpServletResponse.SC_METHOD_NOT_ALLOWED);
            }
        } catch (SQLException e) {
            error(response, e);
        }
    }

    private void registrar(HttpServletRequest request, HttpServletResponse response)
            throws SQLException, ServletException, IOException {
        Integer vendedorId = entero(request.getParameter("vendedorId"));
        String numero = recortar(request.getParameter("numero"));
        String prefijo = recortar(request.getParameter("prefijo")).toUpperCase();
        Integer desde = entero(request.getParameter("rangoDesde"));
        Integer hasta = entero(request.getParameter("rangoHasta"));
        LocalDate fechaDesde = fecha(request.getParameter("fechaDesde"));
        LocalDate fechaHasta = fecha(request.getParameter("fechaHasta"));

        Map<String, String> errores = ResolucionValidador.validar(vendedorId, numero, prefijo, desde, hasta,
                fechaDesde, fechaHasta);
        // solo se acepta un usuario que de verdad pueda facturar: el navegador no es confiable
        if (vendedorId != null && usuarioDAO.listarVendedores().stream().noneMatch(v -> v.getId() == vendedorId)) {
            errores.put("vendedor", "Selecciona un vendedor válido.");
        }
        if (!errores.containsKey("numero") && resolucionDAO.existeNumero(numero)) {
            errores.put("numero", "Ya existe una resolución con ese número.");
        }
        if (!errores.containsKey("vendedor") && !errores.containsKey("prefijo")
                && resolucionDAO.existePrefijo(vendedorId, prefijo)) {
            errores.put("prefijo", "Ese vendedor ya usa ese prefijo.");
        }

        Resolucion r = new Resolucion();
        r.setVendedorId(vendedorId == null ? 0 : vendedorId);
        r.setNumero(numero);
        r.setPrefijo(prefijo);
        r.setRangoDesde(desde == null ? 0 : desde);
        r.setRangoHasta(hasta == null ? 0 : hasta);
        r.setFechaDesde(fechaDesde);
        r.setFechaHasta(fechaHasta);

        if (errores.isEmpty()) {
            try {
                resolucionDAO.registrar(r);
                response.sendRedirect(request.getContextPath() + "/facturacion/resoluciones?msg=creada");
                return;
            } catch (SQLException e) {
                if (e.getErrorCode() != 1062) {   // ER_DUP_ENTRY: otra petición ganó la carrera
                    throw e;
                }
                errores.put("prefijo", "Ese vendedor ya usa ese prefijo, o ese número de resolución ya existe.");
            }
        }
        mostrar(request, response, r, errores);
    }

    private void desactivar(HttpServletRequest request, HttpServletResponse response)
            throws SQLException, IOException {
        Integer id = entero(request.getParameter("id"));
        if (id == null) {
            response.sendError(HttpServletResponse.SC_BAD_REQUEST);
            return;
        }
        if (!resolucionDAO.desactivar(id)) {
            response.sendError(HttpServletResponse.SC_NOT_FOUND);
            return;
        }
        response.sendRedirect(request.getContextPath() + "/facturacion/resoluciones?msg=desactivada");
    }

    private void mostrar(HttpServletRequest request, HttpServletResponse response, Resolucion nueva,
                         Map<String, String> errores) throws SQLException, ServletException, IOException {
        List<Resolucion> resoluciones = resolucionDAO.listar();
        List<Usuario> vendedores = usuarioDAO.listarVendedores();
        Set<Integer> conResolucion = new HashSet<>();
        for (Resolucion r : resoluciones) {
            if (r.isActiva() && r.isVigente()) {
                conResolucion.add(r.getVendedorId());
            }
        }
        // vendedores que hoy no pueden facturar: ninguna resolución activa y vigente
        List<Usuario> sinResolucion = vendedores.stream().filter(v -> !conResolucion.contains(v.getId())).toList();

        request.setAttribute("resoluciones", resoluciones);
        request.setAttribute("vendedores", vendedores);
        request.setAttribute("sinResolucion", sinResolucion);
        request.setAttribute("nueva", nueva);
        request.setAttribute("errores", errores);
        request.getRequestDispatcher(VISTA).forward(request, response);
    }

    private static Integer entero(String s) {
        try {
            return s == null || s.isBlank() ? null : Integer.valueOf(s.trim());
        } catch (NumberFormatException e) {
            return null;
        }
    }

    private static LocalDate fecha(String s) {
        try {
            return s == null || s.isBlank() ? null : LocalDate.parse(s.trim());
        } catch (DateTimeParseException e) {
            return null;
        }
    }

    private static String recortar(String s) {
        return s == null ? "" : s.trim();
    }

    private void error(HttpServletResponse response, SQLException e) throws IOException {
        LOG.log(Level.SEVERE, "Error en las resoluciones de facturación", e);
        response.sendError(HttpServletResponse.SC_INTERNAL_SERVER_ERROR);
    }
}
