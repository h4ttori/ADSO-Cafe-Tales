<%@ page contentType="text/html;charset=UTF-8" language="java" %>
<%@ taglib prefix="c" uri="jakarta.tags.core" %>
<jsp:include page="/WEB-INF/views/layout/cabecera.jsp">
    <jsp:param name="titulo" value="Crear cuenta"/>
</jsp:include>

<section class="tarjeta tarjeta-login">
    <h1>Crear cuenta</h1>

    <form method="post" action="${pageContext.request.contextPath}/registro" data-validar novalidate>
        <label for="nombre">Nombre completo</label>
        <input type="text" id="nombre" name="nombre" required maxlength="120" autocomplete="name"
               value="<c:out value='${nombre}'/>" class="${empty errores.nombre ? '' : 'invalido'}">
        <c:if test="${not empty errores.nombre}"><p class="error-campo" role="alert"><c:out value="${errores.nombre}"/></p></c:if>

        <label for="email">Correo electrónico</label>
        <input type="email" id="email" name="email" required maxlength="120" autocomplete="username"
               value="<c:out value='${email}'/>" class="${empty errores.email ? '' : 'invalido'}">
        <c:if test="${not empty errores.email}"><p class="error-campo" role="alert"><c:out value="${errores.email}"/></p></c:if>

        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"
               class="${empty errores.password ? '' : 'invalido'}">
        <p class="nota">Mínimo 8 caracteres.</p>
        <c:if test="${not empty errores.password}"><p class="error-campo" role="alert"><c:out value="${errores.password}"/></p></c:if>

        <label for="confirmacion">Repite la contraseña</label>
        <input type="password" id="confirmacion" name="confirmacion" required minlength="8" autocomplete="new-password"
               class="${empty errores.confirmacion ? '' : 'invalido'}">
        <c:if test="${not empty errores.confirmacion}"><p class="error-campo" role="alert"><c:out value="${errores.confirmacion}"/></p></c:if>

        <button type="submit" class="boton">Crear cuenta</button>
    </form>
    <p class="nota">¿Ya tienes cuenta? <a href="${pageContext.request.contextPath}/login">Inicia sesión</a></p>
</section>

<jsp:include page="/WEB-INF/views/layout/pie.jsp"/>
