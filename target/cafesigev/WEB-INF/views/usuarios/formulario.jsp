<%@ page contentType="text/html;charset=UTF-8" language="java" %>
<%@ taglib prefix="c" uri="jakarta.tags.core" %>
<jsp:include page="/WEB-INF/views/layout/cabecera.jsp">
    <jsp:param name="titulo" value="${esNuevo ? 'Nuevo usuario' : 'Editar usuario'}"/>
</jsp:include>

<section class="tarjeta tarjeta-form">
    <h1><c:out value="${esNuevo ? 'Nuevo usuario' : 'Editar usuario'}"/></h1>

    <form method="post" action="${pageContext.request.contextPath}/usuarios/guardar" data-validar novalidate>
        <input type="hidden" name="id" value="${u.id}">

        <label for="nombre">Nombre completo</label>
        <input type="text" id="nombre" name="nombre" required maxlength="120"
               value="<c:out value='${u.nombre}'/>" class="${empty errores.nombre ? '' : 'invalido'}">
        <c:if test="${not empty errores.nombre}"><p class="error-campo" role="alert"><c:out value="${errores.nombre}"/></p></c:if>

        <label for="email">Correo electrónico</label>
        <input type="email" id="email" name="email" required maxlength="120"
               value="<c:out value='${u.email}'/>" class="${empty errores.email ? '' : 'invalido'}">
        <c:if test="${not empty errores.email}"><p class="error-campo" role="alert"><c:out value="${errores.email}"/></p></c:if>

        <label for="rolId">Rol</label>
        <select id="rolId" name="rolId" required class="${empty errores.rol ? '' : 'invalido'}">
            <option value="">Selecciona…</option>
            <c:forEach var="r" items="${roles}">
                <option value="${r.id}" ${u.rol.id == r.id ? 'selected' : ''}><c:out value="${r.nombre}"/></option>
            </c:forEach>
        </select>
        <c:if test="${not empty errores.rol}"><p class="error-campo" role="alert"><c:out value="${errores.rol}"/></p></c:if>

        <c:if test="${esNuevo}">
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" required minlength="8"
                   autocomplete="new-password" class="${empty errores.password ? '' : 'invalido'}">
            <p class="nota">Mínimo 8 caracteres.</p>
            <c:if test="${not empty errores.password}"><p class="error-campo" role="alert"><c:out value="${errores.password}"/></p></c:if>
        </c:if>

        <div class="botones">
            <button type="submit" class="boton boton-inline">Guardar</button>
            <a href="${pageContext.request.contextPath}/usuarios">Cancelar</a>
        </div>
    </form>
</section>

<jsp:include page="/WEB-INF/views/layout/pie.jsp"/>
