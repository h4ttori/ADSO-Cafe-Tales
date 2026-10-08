<%@ page contentType="text/html;charset=UTF-8" language="java" %>
<%@ taglib prefix="c" uri="jakarta.tags.core" %>
<jsp:include page="/WEB-INF/views/layout/cabecera.jsp">
    <jsp:param name="titulo" value="Resoluciones de facturación"/>
</jsp:include>

<section class="tarjeta">
    <h1>Resoluciones de facturación</h1>

    <c:choose>
        <c:when test="${param.msg == 'creada'}"><p class="aviso aviso-ok" role="status">Resolución registrada.</p></c:when>
        <c:when test="${param.msg == 'desactivada'}"><p class="aviso aviso-ok" role="status">Resolución desactivada.</p></c:when>
    </c:choose>

    <c:if test="${not empty sinResolucion}">
        <p class="aviso aviso-error" role="alert">Sin resolución activa y vigente, estos vendedores no pueden facturar:
            <c:forEach var="v" items="${sinResolucion}" varStatus="estado"><c:out value="${v.nombre}"/><c:if test="${not estado.last}">, </c:if></c:forEach>.
        </p>
    </c:if>

    <c:choose>
        <c:when test="${empty resoluciones}">
            <p class="nota">Aún no hay resoluciones registradas.</p>
        </c:when>
        <c:otherwise>
            <div class="tabla-contenedor">
                <table class="tabla">
                    <thead>
                        <tr><th>Vendedor</th><th>Número</th><th>Prefijo</th><th>Rango</th><th>Vigencia</th>
                            <th>Usados</th><th>Disponibles</th><th>Estado</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <c:forEach var="r" items="${resoluciones}">
                            <tr class="${r.pocosNumeros ? 'fila-alerta' : ''}">
                                <td><c:out value="${r.vendedorNombre}"/></td>
                                <td><c:out value="${r.numero}"/></td>
                                <td><c:out value="${r.prefijo}"/></td>
                                <td><c:out value="${r.rangoDesde}"/> – <c:out value="${r.rangoHasta}"/></td>
                                <td><c:out value="${r.fechaDesde}"/> a <c:out value="${r.fechaHasta}"/></td>
                                <td><c:out value="${r.usados}"/></td>
                                <td>
                                    <c:out value="${r.disponibles}"/>
                                    <c:if test="${r.pocosNumeros}">
                                        <strong role="alert">¡Quedan pocos números! Solicita una resolución nueva a la DIAN.</strong>
                                    </c:if>
                                </td>
                                <td><span class="estado estado-${r.activa ? 'activo' : 'inactivo'}"><c:out value="${r.estado}"/></span></td>
                                <td class="acciones">
                                    <c:if test="${r.activa}">
                                        <form method="post" action="${pageContext.request.contextPath}/facturacion/resoluciones/desactivar" class="en-linea">
                                            <input type="hidden" name="id" value="${r.id}">
                                            <button type="submit" class="enlace">Desactivar</button>
                                        </form>
                                    </c:if>
                                </td>
                            </tr>
                        </c:forEach>
                    </tbody>
                </table>
            </div>
        </c:otherwise>
    </c:choose>
</section>

<section class="tarjeta tarjeta-form">
    <h2>Registrar resolución</h2>

    <form method="post" action="${pageContext.request.contextPath}/facturacion/resoluciones/nueva" data-validar novalidate>
        <label for="vendedorId">Vendedor</label>
        <select id="vendedorId" name="vendedorId" required class="${empty errores.vendedor ? '' : 'invalido'}">
            <option value="">Selecciona…</option>
            <c:forEach var="v" items="${vendedores}">
                <option value="${v.id}" ${nueva.vendedorId == v.id ? 'selected' : ''}><c:out value="${v.nombre}"/></option>
            </c:forEach>
        </select>
        <c:if test="${not empty errores.vendedor}"><p class="error-campo" role="alert"><c:out value="${errores.vendedor}"/></p></c:if>

        <label for="numero">Número de la resolución</label>
        <input type="text" id="numero" name="numero" required maxlength="30"
               value="<c:out value='${nueva.numero}'/>" class="${empty errores.numero ? '' : 'invalido'}">
        <c:if test="${not empty errores.numero}"><p class="error-campo" role="alert"><c:out value="${errores.numero}"/></p></c:if>

        <label for="prefijo">Prefijo</label>
        <input type="text" id="prefijo" name="prefijo" required maxlength="10"
               value="<c:out value='${nueva.prefijo}'/>" class="${empty errores.prefijo ? '' : 'invalido'}">
        <c:if test="${not empty errores.prefijo}"><p class="error-campo" role="alert"><c:out value="${errores.prefijo}"/></p></c:if>

        <label for="rangoDesde">Rango desde</label>
        <input type="number" id="rangoDesde" name="rangoDesde" required min="1"
               value="${nueva.rangoDesde > 0 ? nueva.rangoDesde : ''}" class="${empty errores.rangoDesde ? '' : 'invalido'}">
        <c:if test="${not empty errores.rangoDesde}"><p class="error-campo" role="alert"><c:out value="${errores.rangoDesde}"/></p></c:if>

        <label for="rangoHasta">Rango hasta</label>
        <input type="number" id="rangoHasta" name="rangoHasta" required min="1" data-no-menor-que="rangoDesde"
               data-mensaje="El rango final no puede ser menor que el inicial."
               value="${nueva.rangoHasta > 0 ? nueva.rangoHasta : ''}" class="${empty errores.rangoHasta ? '' : 'invalido'}">
        <c:if test="${not empty errores.rangoHasta}"><p class="error-campo" role="alert"><c:out value="${errores.rangoHasta}"/></p></c:if>

        <label for="fechaDesde">Vigente desde</label>
        <input type="date" id="fechaDesde" name="fechaDesde" required
               value="<c:out value='${nueva.fechaDesde}'/>" class="${empty errores.fechaDesde ? '' : 'invalido'}">
        <c:if test="${not empty errores.fechaDesde}"><p class="error-campo" role="alert"><c:out value="${errores.fechaDesde}"/></p></c:if>

        <label for="fechaHasta">Vigente hasta</label>
        <input type="date" id="fechaHasta" name="fechaHasta" required data-no-menor-que="fechaDesde"
               data-mensaje="La fecha final no puede ser anterior a la inicial."
               value="<c:out value='${nueva.fechaHasta}'/>" class="${empty errores.fechaHasta ? '' : 'invalido'}">
        <c:if test="${not empty errores.fechaHasta}"><p class="error-campo" role="alert"><c:out value="${errores.fechaHasta}"/></p></c:if>

        <p class="nota">El contador arranca en el rango inicial menos uno: la primera factura sale con el número inicial.</p>

        <div class="botones">
            <button type="submit" class="boton boton-inline">Guardar</button>
        </div>
    </form>
</section>

<jsp:include page="/WEB-INF/views/layout/pie.jsp"/>
