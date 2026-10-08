<%@ page contentType="text/html;charset=UTF-8" language="java" %>
<%@ taglib prefix="c" uri="jakarta.tags.core" %>
<%--
    Menú. Cada opción se oculta con el MISMO Set de permisos que usa el filtro para bloquear:
    ocultar sin bloquear es un error de seguridad; bloquear sin ocultar, uno de usabilidad.

    Cada módulo agrega aquí su entrada cuando se implementa, con su permiso. Ejemplo:

        <c:if test="${permisos.contains('CAT_ADMINISTRAR')}">
            <a href="${pageContext.request.contextPath}/categorias">Categorías</a>
        </c:if>
--%>
<nav class="menu">
    <c:if test="${not empty permisos}">
        <a href="${pageContext.request.contextPath}/inicio">Inicio</a>
        <c:if test="${permisos.contains('USR_ADMINISTRAR')}">
            <a href="${pageContext.request.contextPath}/usuarios">Usuarios</a>
        </c:if>
        <c:if test="${permisos.contains('ROL_ADMINISTRAR')}">
            <a href="${pageContext.request.contextPath}/roles/permisos">Roles y permisos</a>
        </c:if>

        <c:if test="${permisos.contains('RES_ADMINISTRAR')}">
            <a href="${pageContext.request.contextPath}/facturacion/resoluciones">Resoluciones</a>
        </c:if>

        <span class="menu-usuario"><c:out value="${usuario.nombre}"/></span>
        <a href="${pageContext.request.contextPath}/logout">Salir</a>
    </c:if>
    <c:if test="${empty permisos}">
        <a href="${pageContext.request.contextPath}/login">Iniciar sesión</a>
        <a href="${pageContext.request.contextPath}/registro">Registrarse</a>
    </c:if>
</nav>
